<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-repository.php';
require_once __DIR__ . '/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';

require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-submission.php';
require_once __DIR__ . '/../privacy/class-epicformbuilder-privacy-classifier.php';

class Epicformbuilder_Repositories_Submissions implements Epicformbuilder_Repository {

	/** @var int default MySQL query limit */
	public const DEFAULT_LIMIT = 20;

	/** @var string  */
	public static string $table = 'epicforms_submissions';

	/** @var Epicformbuilder_Factories_Submission  */
	private Epicformbuilder_Factories_Submission $submission_factory;

	/** @var Epicformbuilder_Factories_Form  */
	private Epicformbuilder_Factories_Form $form_factory;

	/**
	 * Cached per-request result of {@see self::anonymized_column_exists()}.
	 *
	 * @since 1.0.0
	 * @var bool|null
	 */
	private static ?bool $anonymized_column_exists = null;

	/**
	 * @param Epicformbuilder_Factories_Form        $form_factory
	 * @param Epicformbuilder_Factories_Submission  $response_factory
	 */
	public function __construct( Epicformbuilder_Factories_Form $form_factory, Epicformbuilder_Factories_Submission $submission_factory ) {
		$this->form_factory       = $form_factory;
		$this->submission_factory = $submission_factory;
	}

	/**
	 * Whether the submissions table has the anonymized_utc column yet.
	 *
	 * A site upgraded (rather than freshly installed) may not have run the
	 * migration that adds this column: migrations only run when something
	 * triggers the runner (an admin visiting wp-admin, or `wp epicforms
	 * migrate`), and there is no guarantee any admin ever loads a page on a
	 * given site. docs/migrations.md is explicit that the shipped release
	 * must still work correctly on the old schema until the migration
	 * catches it up — so callers use this to adapt rather than assuming the
	 * column is there.
	 *
	 * Cached in a static after the first check, so a request that calls
	 * this more than once (the eraser checking up front, then find_by_email()
	 * checking again) costs at most one query.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function anonymized_column_exists(): bool {
		if ( null !== self::$anonymized_column_exists ) {
			return self::$anonymized_column_exists;
		}

		global $wpdb;

		$table = $wpdb->prefix . self::$table;

		// Table name cannot be bound; it is a plugin-authored constant,
		// never request input. Backticked to survive reserved words.
		$found = $wpdb->get_results(
			$wpdb->prepare( "SHOW COLUMNS FROM `{$table}` LIKE %s", 'anonymized_utc' ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		self::$anonymized_column_exists = ! empty( $found );

		return self::$anonymized_column_exists;
	}

	/**
	 * Clears the cached anonymized_utc column check.
	 *
	 * Registered on `switch_blog` in production (see
	 * Epicformbuilder::define_common_hooks()) so a multisite
	 * switch_to_blog() call cannot serve a cached "column exists" result
	 * from one site while another, differently migrated site is current.
	 * Also used by tests that drop or restore the column within one
	 * PHPUnit process, to force the next call to re-check rather than reuse
	 * a stale cached result from an earlier test.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function reset_anonymized_column_cache(): void {
		self::$anonymized_column_exists = null;
	}

	/**
	 * @param string $uid
	 *
	 * @return array{"form": Epicformbuilder_Models_Form, "submission": Epicformbuilder_Models_Submission}
	 * @throws Exception
	 */
	public function get( string $uid ): array {
		global $wpdb;

		$table_submissions = $wpdb->prefix . self::$table;
		$table_forms       = $wpdb->prefix . Epicformbuilder_Repositories_Forms::$table;

		$sql = /** @lang MySQL SQL */ "
			SELECT
				rsp.uid,
				rsp.form_uid,
				rsp.revision,
				rsp.json AS response_json,
				rsp.created_utc AS response_created_utc,
				rsp.viewed_utc AS response_viewed_utc,
				rsp.serial_monthly_form_total,
				rsp.serial_monthly_total,
				frm.json AS form_json,
				frm.is_deleted AS form_is_deleted,
				frm.created_utc AS form_created_utc,
				frm.updated_utc AS form_updated_utc
			FROM {$table_submissions} AS rsp
			LEFT JOIN {$table_forms} AS frm ON rsp.form_uid = frm.uid AND rsp.revision = frm.revision
			WHERE rsp.uid = %s AND rsp.is_deleted = 0
			LIMIT 1
		";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, $uid );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$data = $wpdb->get_row( $query, ARRAY_A );

		if ( null === $data ) {
			$form       = new Epicformbuilder_Models_No_Form( 'undefined' );
			$submission = new Epicformbuilder_Models_No_Submission( $uid );
		} else {

			$submission = $this->submission_factory->create(
				$data['uid'],
				$data['form_uid'],
				intval( $data['revision'] ),
				$data['response_json'],
				$data['response_created_utc'],
				$data['response_viewed_utc'],
				intval( $data['serial_monthly_form_total'] ),
				intval( $data['serial_monthly_total'] )
			);

			$form = $this->form_factory->form(
				$data['form_uid'],
				intval( $data['revision'] ),
				$data['form_json'],
				intval( $data['form_is_deleted'] ),
				$data['form_created_utc'],
				$data['form_updated_utc']
			);
		}

		return [
			'form'       => $form,
			'submission' => $submission,
		];
	}

	/**
	 * Every submission holding this address in an identity field.
	 *
	 * Matching is two-stage. The SQL LIKE is a coarse prefilter over the
	 * JSON blob — the table has no email column, so there is nothing to
	 * index on — and PHP then verifies the address actually sits in a field
	 * the classifier calls identity. Without that second stage a submission
	 * would match because someone mentioned an address in a paragraph.
	 *
	 * Soft-deleted rows are included: they are still stored personal data.
	 * Already-anonymized rows are excluded, which is what lets the eraser
	 * drain its own result set (spec 5.2).
	 *
	 * A submission whose form revision is missing is returned with a
	 * No_Form, so callers can fail closed rather than never seeing it.
	 *
	 * The LIKE prefilter runs against the JSON-encoded blob as stored, and
	 * PHP's json_encode() escapes non-ASCII characters to \uXXXX by default.
	 * An address whose local part contains non-ASCII characters therefore
	 * never matches the raw-text LIKE and is silently never found.
	 *
	 * $limit/$offset apply to the SQL prefilter, before stage-two
	 * verification, so a page of up to $limit rows can verify down to fewer
	 * than $limit results. A caller paginating this method must decide
	 * "done" from $scanned (how many rows the SQL actually returned), never
	 * from count( $found ), or it will stop early and leave data behind.
	 *
	 * On a site that has not yet run the migration adding anonymized_utc
	 * (see {@see self::anonymized_column_exists()}), the `anonymized_utc IS
	 * NULL` predicate is omitted rather than left in to error the query.
	 * This is semantically identical to including it: without the column,
	 * nothing could ever have been anonymized, so every matching submission
	 * is still "not anonymized" and belongs in the result. Leaving the
	 * predicate in on the old schema would instead error the query outright
	 * ("Unknown column"), $wpdb would return no rows, and an export would
	 * silently tell a data subject Epic Forms holds nothing about them.
	 *
	 * The ORDER BY breaks ties on rsp.uid (the primary key, unique and
	 * non-null) after created_utc. created_utc is a datetime with 1-second
	 * resolution, so without a tie-break two submissions in the same second
	 * have undefined relative order in MySQL — a row could then appear on
	 * two pages, or on none, across separate OFFSET-paginated calls. The
	 * tie-break makes the ordering a deterministic total order, so pages
	 * stay stable across calls and the exporter can paginate without
	 * silently dropping or duplicating a submission.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $email   Address to match.
	 * @param int      $limit   Maximum rows for the SQL to scan.
	 * @param int      $offset  Rows to skip. Erasers must leave this at 0.
	 * @param int|null $scanned Out param: number of rows the SQL returned,
	 *                          before stage-two verification. Set on every
	 *                          return path, including the early ones (0).
	 *
	 * @return array List of [ 'form' => ..., 'submission' => ... ].
	 * @throws Exception If date time could not be created.
	 */
	public function find_by_email( string $email, int $limit = 50, int $offset = 0, ?int &$scanned = null ): array {
		global $wpdb;

		$scanned = 0;

		$email = trim( $email );

		if ( '' === $email ) {
			return [];
		}

		$table_submissions = $wpdb->prefix . self::$table;
		$table_forms       = $wpdb->prefix . Epicformbuilder_Repositories_Forms::$table;

		$anonymized_predicate = self::anonymized_column_exists() ? 'rsp.anonymized_utc IS NULL AND ' : '';

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = /** @lang MySQL SQL */ "
			SELECT
				rsp.uid,
				rsp.form_uid,
				rsp.revision,
				rsp.json AS response_json,
				rsp.created_utc AS response_created_utc,
				rsp.viewed_utc AS response_viewed_utc,
				rsp.serial_monthly_form_total,
				rsp.serial_monthly_total,
				frm.json AS form_json,
				frm.is_deleted AS form_is_deleted,
				frm.created_utc AS form_created_utc,
				frm.updated_utc AS form_updated_utc
			FROM {$table_submissions} AS rsp
			LEFT JOIN {$table_forms} AS frm ON rsp.form_uid = frm.uid AND rsp.revision = frm.revision
			WHERE {$anonymized_predicate}rsp.json LIKE %s
			ORDER BY rsp.created_utc ASC, rsp.uid ASC
			LIMIT %d OFFSET %d
		";

		// esc_like() first: an address containing _ or % would otherwise act
		// as a LIKE wildcard and match submissions belonging to other people.
		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql,
			'%' . $wpdb->esc_like( $email ) . '%',
			$limit,
			$offset
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $query, ARRAY_A );

		$scanned = count( $rows );

		if ( empty( $rows ) ) {
			return [];
		}

		$found = [];

		foreach ( $rows as $row ) {
			// A single corrupted row must not take down an entire export or
			// erasure request for every other submission. json_decode()
			// returns null for malformed JSON, and the submission factory
			// assigns that straight into a typed `array $json` property --
			// an uncaught TypeError that would otherwise abort the whole
			// scan. $scanned already counts this row, which is what the
			// caller's pagination contract needs; it simply never joins
			// $found.
			if ( ! is_array( json_decode( (string) $row['response_json'], true ) ) ) {
				continue;
			}

			$submission = $this->submission_factory->create(
				$row['uid'],
				$row['form_uid'],
				intval( $row['revision'] ),
				$row['response_json'],
				$row['response_created_utc'],
				$row['response_viewed_utc'],
				intval( $row['serial_monthly_form_total'] ),
				intval( $row['serial_monthly_total'] )
			);

			if ( null === $row['form_json'] ) {
				// The revision is gone. Hand it back with a No_Form so the
				// caller can retain and report it (spec 5.5).
				$found[] = [
					'form'       => new Epicformbuilder_Models_No_Form( $row['form_uid'] ),
					'submission' => $submission,
				];

				continue;
			}

			$form = $this->form_factory->form(
				$row['form_uid'],
				intval( $row['revision'] ),
				$row['form_json'],
				intval( $row['form_is_deleted'] ),
				$row['form_created_utc'],
				$row['form_updated_utc']
			);

			if ( ! self::holds_email_in_identity_field( $form, $submission, $email ) ) {
				continue;
			}

			$found[] = [
				'form'       => $form,
				'submission' => $submission,
			];
		}

		return $found;
	}

	/**
	 * Whether the address appears in a field the classifier calls identity.
	 *
	 * @since 1.0.0
	 *
	 * @param Epicformbuilder_Models_Form       $form       Form at the submission's revision.
	 * @param Epicformbuilder_Models_Submission $submission Submission to inspect.
	 * @param string                            $email      Address to match.
	 *
	 * @return bool
	 */
	private static function holds_email_in_identity_field(
		Epicformbuilder_Models_Form $form,
		Epicformbuilder_Models_Submission $submission,
		string $email
	): bool {
		foreach ( $form->json->steps as $step ) {
			foreach ( $step->fields as $field ) {
				if ( ! Epicformbuilder_Privacy_Classifier::is_identity( $field->component ) ) {
					continue;
				}

				$value = $submission->json[ $field->id ] ?? '';

				if ( is_string( $value ) && 0 === strcasecmp( trim( $value ), $email ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * @param string    $form_uid
	 * @param int       $start
	 * @param int       $limit
	 *
	 * @return array
	 * @throws Exception
	 */
	public function all( string $form_uid, int $start = 0, int $limit = self::DEFAULT_LIMIT ) : array {
		global $wpdb;

		$table       = $wpdb->prefix . self::$table;
		$table_forms = $wpdb->prefix . Epicformbuilder_Repositories_Forms::$table;

		$sql = /** @lang MySQL SQL */ "
			SELECT
			    rsp.uid,
			    rsp.form_uid,
			    rsp.revision,
			    rsp.json AS response_json,
			    rsp.created_utc AS response_created_utc,
			    rsp.viewed_utc AS response_viewed_utc,
			    rsp.serial_monthly_form_total,
			    rsp.serial_monthly_total,
			    frm.json AS form_json,
			    frm.is_deleted AS form_is_deleted,
			    frm.created_utc AS form_created_utc,
			    frm.updated_utc AS form_updated_utc
			FROM {$table} AS rsp
			LEFT JOIN {$table_forms} AS frm ON rsp.form_uid = frm.uid AND rsp.revision = frm.revision
			WHERE rsp.form_uid = %s AND rsp.is_deleted = 0
			ORDER BY rsp.created_utc DESC
			LIMIT %d, %d
		";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, $form_uid, $start, $limit );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $query, ARRAY_A );

		$submissions = [];

		foreach ( $rows as $data ) {
			$submission = $this->submission_factory->create(
				$data['uid'],
				$data['form_uid'],
				intval( $data['revision'] ),
				$data['response_json'],
				$data['response_created_utc'],
				$data['response_viewed_utc'],
				intval( $data['serial_monthly_form_total'] ),
				intval( $data['serial_monthly_total'] )
			);
			$form = $this->form_factory->form(
				$data['form_uid'],
				intval( $data['revision'] ),
				$data['form_json'],
				intval( $data['form_is_deleted'] ),
				$data['form_created_utc'],
				$data['form_updated_utc']
			);
			$submissions[ $data['uid'] ] = [
				'form'       => $form,
				'submission' => $submission,
			];
		}

		return $submissions;
	}

	/**
	 * @param int $start
	 * @param int $limit
	 * @return array
	 * @throws Exception
	 */
	public function get_recent( int $start, int $limit ) {
		global $wpdb;

		$table_submissions = $wpdb->prefix . self::$table;
		$table_forms       = $wpdb->prefix . Epicformbuilder_Repositories_Forms::$table;
		$sql               = /** @lang MySQL SQL */ "
				SELECT
					rsp.uid,
					rsp.form_uid,
					rsp.revision,
					rsp.`json` AS response_json,
					rsp.created_utc AS response_created_utc,
					rsp.viewed_utc AS response_viewed_utc,
					rsp.serial_monthly_form_total,
					rsp.serial_monthly_total,
					frm.json AS form_json,
					frm.is_deleted AS form_is_deleted,
					frm.created_utc AS form_created_utc,
					frm.updated_utc AS form_updated_utc
				FROM {$table_submissions} AS rsp
				LEFT JOIN {$table_forms} AS frm ON rsp.form_uid = frm.uid AND rsp.revision = frm.revision
				WHERE rsp.is_deleted = 0
				ORDER BY rsp.created_utc DESC
				LIMIT %d, %d
			";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, $start, $limit );

		$submissions = [];
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		foreach ( $wpdb->get_results( $query, ARRAY_A ) as $data ) {
			$submission = $this->submission_factory->create(
				$data['uid'],
				$data['form_uid'],
				intval( $data['revision'] ),
				$data['response_json'],
				$data['response_created_utc'],
				$data['response_viewed_utc'],
				intval( $data['serial_monthly_form_total'] ),
				intval( $data['serial_monthly_total'] )
			);

			$form = $this->form_factory->form(
				$data['form_uid'],
				intval( $data['revision'] ),
				$data['form_json'],
				intval( $data['form_is_deleted'] ),
				$data['form_created_utc'],
				$data['form_updated_utc']
			);

			$submissions[ $data['uid'] ] = [
				'form'       => $form,
				'submission' => $submission,
			];
		}

		return $submissions;
	}

	/**
	 * Get submissions by form in range
	 *
	 * @since 1.0.0
	 *
	 * @param string $form Form UID.
	 * @param DateTime $from Start date.
	 * @param DateTime $to End date.
	 * @return Generator Submissions.
	 * @throws Exception If date time could not be created.
	 */
	public function get_by_form_in_range( string $form, DateTime $from, DateTime $to ): Generator {
		global $wpdb;

		$table_submissions = $wpdb->prefix . self::$table;
		$table_forms       = $wpdb->prefix . Epicformbuilder_Repositories_Forms::$table;

		$form_uid = $form; // $form is reused for each row's form model below.
		$batch    = 500;
		$cursor   = null;

		// Read in keyset-paginated batches, newest first, so a large export
		// never holds every row in memory. The (created_utc, uid) cursor stays
		// stable while new submissions arrive, unlike an OFFSET.
		do {
			$after  = '';
			$values = [ $form_uid, $from->format( 'Y-m-d 00:00:00' ), $to->format( 'Y-m-d 23:59:59' ) ];

			if ( null !== $cursor ) {
				$after = 'AND ( rsp.created_utc < %s OR ( rsp.created_utc = %s AND rsp.uid < %s ) )';
				array_push( $values, $cursor[0], $cursor[0], $cursor[1] );
			}

			$values[] = $batch;

			// phpcs:ignore Generic.Commenting.DocComment.MissingShort
			$sql = /** @lang MySQL SQL */ "
				SELECT
					rsp.uid,
					rsp.form_uid,
					rsp.revision,
					rsp.json AS response,
					rsp.created_utc AS response_created_utc,
					rsp.viewed_utc AS response_viewed_utc,
					rsp.serial_monthly_form_total,
					rsp.serial_monthly_total,
					frm.json AS form,
					frm.created_utc AS form_created_utc,
					frm.updated_utc AS form_updated_utc
				FROM {$table_submissions} AS rsp
				LEFT JOIN {$table_forms} AS frm ON rsp.form_uid = frm.uid AND rsp.revision = frm.revision
				WHERE
					rsp.form_uid = %s
					AND rsp.created_utc BETWEEN %s AND %s
					AND rsp.is_deleted = 0
					{$after}
				ORDER BY rsp.created_utc DESC, rsp.uid DESC
				LIMIT %d
			";

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$rows    = $wpdb->get_results( $wpdb->prepare( $sql, $values ), ARRAY_A );
			$fetched = count( $rows );

			foreach ( $rows as $row ) {
				$cursor = [ $row['response_created_utc'], $row['uid'] ];

				$form = $this->form_factory->form(
					$row['form_uid'],
					intval( $row['revision'] ),
					$row['form'],
					0,
					$row['form_created_utc'],
					$row['form_updated_utc'],
				);

				$submission = $this->submission_factory->create(
					$row['uid'],
					$row['form_uid'],
					intval( $row['revision'] ),
					$row['response'],
					$row['response_created_utc'],
					$row['response_viewed_utc'],
					intval( $row['serial_monthly_form_total'] ),
					intval( $row['serial_monthly_total'] ),
				);

				yield array_reduce(
					$form->json->steps,
					function ( $acc, $step ) use ( $submission ) {
						return array_reduce(
							$step->fields,
							function ( $acc, Epicformbuilder_Models_Form_Json_Field $field ) use ( $submission ) {
								$data = [
									'id'        => $field->id,
									'component' => $field->component,
									'label'     => $field->label,
									'required'  => $field->required,
									'options'   => $field->options ?? [],
									'value'     => $submission->json[ $field->id ] ?? '',
								];

								if ( Epicformbuilder_Models_Form_Json_Field::TYPE_DATE === $field->component ) {
									$data['format'] = $field->format;
								}

								$acc[ $field->id ] = $data;
								return $acc;
							},
							$acc
						);
					},
					[]
				);
			}
		} while ( $fetched === $batch );
	}

	/**
	 * Get number of submissions in range
	 *
	 * @since 1.0.0
	 *
	 * @param string $form Form UID.
	 * @param DateTime $from Start date.
	 * @param DateTime $to End date.
	 *
	 * @return int Number of submissions in range.
	 * @throws Exception If date time could not be created.
	 */
	public function get_number_of_submissions_in_range( string $form, DateTime $from, DateTime $to ): int {
		global $wpdb;

		$table_submissions = $wpdb->prefix . self::$table;

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = /** @lang MySQL SQL */ "
			SELECT
				COUNT(rsp.uid)
			FROM {$table_submissions} AS rsp
			WHERE
				rsp.form_uid = %s
				AND rsp.created_utc BETWEEN %s AND %s
				AND rsp.is_deleted = 0
		";
		$statement = $wpdb->prepare(
			$sql, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$form,
			$from->format( 'Y-m-d 00:00:00' ),
			$to->format( 'Y-m-d 23:59:59' )
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return intval( $wpdb->get_var( $statement ) ?? 0 );
	}

	/**
	 * Insert or update a submission.
	 *
	 * @param Epicformbuilder_Models_Submission|Epicformbuilder_Model $data Submission object.
	 *
	 * @return bool
	 */
	public function upsert( Epicformbuilder_Models_Submission $data ): bool {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;

		/*
		 * Serial numbers count within the submission's own UTC month. The
		 * bounds are computed here rather than with MONTH()/YEAR()/
		 * CURRENT_DATE(), and both counts come from one aggregate rather than
		 * a scalar subquery: WordPress Playground's SQLite translation layer
		 * supports neither, and the INSERT failed there, losing the
		 * submission. A range on created_utc also lets MySQL use an index.
		 */
		$month_start = ( new DateTimeImmutable( $data->created_utc->format( 'Y-m-01 00:00:00' ), new DateTimeZone( 'UTC' ) ) );
		$month_end   = $month_start->modify( '+1 month' );

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = /** @lang MySQL SQL */ "
			INSERT INTO {$table}
			(
				`uid`,
				`form_uid`,
				`revision`,
				`json`,
				`is_deleted`,
				`viewed_utc`,
				`created_utc`,
				`serial_monthly_form_total`,
				`serial_monthly_total`
			)
			SELECT
				%s,
				%s,
				%d,
				%s,
				%d,
				NULLIF(%s, ''),
				%s,
				1 + COALESCE(SUM(CASE WHEN form_uid = %s THEN 1 ELSE 0 END), 0),
				1 + COUNT(*)
			FROM {$table}
			WHERE
				created_utc >= %s
				AND created_utc < %s
			ON DUPLICATE KEY UPDATE
				`json` = %s,
				`viewed_utc` = NULLIF(%s, '')
		";

		/*
		 * `viewed_utc` is nullable, but $wpdb->prepare() renders a PHP null as an
		 * empty string rather than NULL. Under a strict sql_mode ('' is not a
		 * valid datetime) that fails the whole INSERT with error 1292 and the
		 * submission is lost; without it the column silently stores a zero date.
		 * NULLIF() turns prepare()'s '' back into a real NULL.
		 */
		/* Cast bool false to empty string. */
		$json   = (string) wp_json_encode( $data->json, JSON_UNESCAPED_SLASHES );
		$viewed = ! is_null( $data->viewed_utc )
			? $data->viewed_utc->format( 'Y-m-d H:i:s' )
			: null;
		$sql    = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql,
			$data->uid,
			$data->form_uid,
			$data->revision,
			$json,
			0,
			$viewed,
			$data->created_utc->format( 'Y-m-d H:i:s' ),
			$data->form_uid,
			$month_start->format( 'Y-m-d H:i:s' ),
			$month_end->format( 'Y-m-d H:i:s' ),
			$json,
			$viewed
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (bool) $wpdb->query( $sql );
	}

	/**
	 * Mark submission is deleted not really deleting it.
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return bool True if submission is deleted, false otherwise.
	 */
	public function delete( string $uid ): bool {
		global $wpdb;

		$table = $wpdb->prefix . static::$table;
		$sql   = /** @lang MySQL SQL */ "
			UPDATE {$table}
			SET
				is_deleted = %d
			WHERE
				uid = %s
		";
		$sql   = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql,
			1,
			$uid
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return 1 === $wpdb->query( $sql );
	}

	/**
	 * Replaces a submission's answers and marks it anonymized.
	 *
	 * The stamp is only written once. Re-running an erasure must not move
	 * the date, because the date records when the person's data actually
	 * left the row.
	 *
	 * @since 1.0.0
	 *
	 * @param string $uid  Submission UID.
	 * @param array  $json Replacement answers.
	 *
	 * @return bool True when a row was updated.
	 */
	public function anonymize( string $uid, array $json ): bool {
		global $wpdb;

		$table = $wpdb->prefix . static::$table;

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = /** @lang MySQL SQL */ "
			UPDATE {$table}
			SET
				json = %s,
				anonymized_utc = COALESCE(anonymized_utc, %s)
			WHERE
				uid = %s
		";

		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql,
			wp_json_encode( $json ),
			gmdate( 'Y-m-d H:i:s' ),
			$uid
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$updated = $wpdb->query( $query );

		if ( false === $updated ) {
			return false;
		}

		wp_cache_delete( $uid, 'epicforms_submissions' );

		// $wpdb->query() returns 0 both for "no such row" and for "row
		// already had these values". Confirm the row exists so an idempotent
		// second erasure still reports success.
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql_count = /** @lang MySQL SQL */ "SELECT COUNT(*) FROM {$table} WHERE uid = %s";
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$sql_count,
				$uid
			)
		);
	}

	/**
	 * Mark submission as viewed.
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return bool True if submission is marked as viewed, false otherwise.
	 * @throws Exception If date time could not be created.
	 */
	public function view( string $uid ): bool {
		global $wpdb;

		$viewed_at = ( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) )->format( 'Y-m-d H:i:s' );
		$table     = $wpdb->prefix . static::$table;
		$sql       = /** @lang MySQL SQL */ "
			UPDATE {$table}
			SET
				viewed_utc = %s
			WHERE
				uid = %s
		";

		$sql = $wpdb->prepare(
			$sql, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$viewed_at,
			$uid
		);
		return 1 === $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
}
