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
require_once __DIR__ . '/../services/class-epicformbuilder-services-action-log.php';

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
	 * Cached per-request result of {@see self::spam_columns_exist()}.
	 *
	 * @since 1.2.0
	 * @var bool|null
	 */
	private static ?bool $spam_columns_exist = null;

	/**
	 * Cached per-request result of {@see self::limit_columns_exist()}.
	 *
	 * @since 1.3.0
	 * @var bool|null
	 */
	private static ?bool $limit_columns_exist = null;

	/**
	 * How an inbox entry's `spam_reason` column notes that its captcha
	 * couldn't be checked: this prefix and the provider's slug.
	 *
	 * @since 1.2.0
	 *
	 * @var string
	 */
	public const UNCHECKED_PREFIX = 'unchecked_';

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
	 * Whether the submissions table has the spam folder columns yet.
	 *
	 * Same reasoning as {@see self::anonymized_column_exists()}: the release
	 * that adds the columns must keep working until its migration has run.
	 * Until then nothing can be put in the spam folder, so every read is an
	 * inbox read and every submission goes to the inbox as before.
	 *
	 * @since 1.2.0
	 *
	 * @return bool
	 */
	public static function spam_columns_exist(): bool {
		if ( null !== self::$spam_columns_exist ) {
			return self::$spam_columns_exist;
		}

		global $wpdb;

		$table = $wpdb->prefix . self::$table;

		// Table name cannot be bound; it is a plugin-authored constant,
		// never request input. Backticked to survive reserved words.
		$found = $wpdb->get_col(
			$wpdb->prepare( "SHOW COLUMNS FROM `{$table}` LIKE %s", 'spam\\_%' ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		// All three, so a migration that stopped halfway reads as not applied.
		self::$spam_columns_exist = 3 === count( array_intersect( (array) $found, [ 'spam_utc', 'spam_reason', 'spam_files_kept_utc' ] ) );

		return self::$spam_columns_exist;
	}

	/**
	 * Clears the cached spam column check.
	 *
	 * Registered on `switch_blog` for the same reason as
	 * {@see self::reset_anonymized_column_cache()}, and called by the
	 * migration that adds the columns.
	 *
	 * @since 1.2.0
	 *
	 * @return void
	 */
	public static function reset_spam_column_cache(): void {
		self::$spam_columns_exist = null;
	}

	/**
	 * Whether the submissions table has the entry limit columns yet.
	 *
	 * Same reasoning as {@see self::spam_columns_exist()}: until the
	 * migration has run, who sent an entry is simply not stored and reads
	 * leave it null.
	 *
	 * @since 1.3.0
	 *
	 * @return bool
	 */
	public static function limit_columns_exist(): bool {
		if ( null !== self::$limit_columns_exist ) {
			return self::$limit_columns_exist;
		}

		global $wpdb;

		$table = $wpdb->prefix . self::$table;

		// Table name cannot be bound; it is a plugin-authored constant,
		// never request input. Backticked to survive reserved words.
		$found = $wpdb->get_col( "SHOW COLUMNS FROM `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		// All three, so a migration that stopped halfway reads as not applied.
		self::$limit_columns_exist = 3 === count( array_intersect( (array) $found, [ 'user_id', 'email', 'over_limit_utc' ] ) );

		return self::$limit_columns_exist;
	}

	/**
	 * Clears the cached entry limit column check.
	 *
	 * Registered on `switch_blog` for the same reason as
	 * {@see self::reset_spam_column_cache()}, and called by the migration
	 * that adds the columns.
	 *
	 * @since 1.3.0
	 *
	 * @return void
	 */
	public static function reset_limit_column_cache(): void {
		self::$limit_columns_exist = null;
	}

	/**
	 * Extra SELECT columns for who sent the entry, or nothing on the old schema.
	 *
	 * @since 1.3.0
	 *
	 * @return string
	 */
	private static function limit_select(): string {
		return self::limit_columns_exist()
			? ', rsp.user_id AS response_user_id, rsp.email AS response_email, rsp.over_limit_utc AS response_over_limit_utc'
			: '';
	}

	/**
	 * Copies who sent the entry onto its submission model.
	 *
	 * @since 1.3.0
	 *
	 * @param Epicformbuilder_Models_Submission $submission Submission built from the row.
	 * @param array                             $row        Row selected with limit_select().
	 *
	 * @return Epicformbuilder_Models_Submission
	 * @throws Exception If a stored date cannot be parsed.
	 */
	private static function hydrate_limits( Epicformbuilder_Models_Submission $submission, array $row ): Epicformbuilder_Models_Submission {
		$submission->user_id        = empty( $row['response_user_id'] ) ? null : (int) $row['response_user_id'];
		$submission->email          = isset( $row['response_email'] ) && '' !== $row['response_email'] ? (string) $row['response_email'] : null;
		$submission->over_limit_utc = empty( $row['response_over_limit_utc'] ) ? null : new DateTime( $row['response_over_limit_utc'], new DateTimeZone( 'UTC' ) );

		return $submission;
	}

	/**
	 * Extra SELECT column for when the entry was anonymized, or nothing on
	 * the old schema (where nothing can have been anonymized).
	 *
	 * @since 1.4.0
	 *
	 * @return string
	 */
	private static function anonymized_select(): string {
		return self::anonymized_column_exists() ? ', rsp.anonymized_utc AS response_anonymized_utc' : '';
	}

	/**
	 * Copies the anonymized stamp of a row onto its submission model.
	 *
	 * @since 1.4.0
	 *
	 * @param Epicformbuilder_Models_Submission $submission Submission built from the row.
	 * @param array                             $row        Row selected with anonymized_select().
	 *
	 * @return Epicformbuilder_Models_Submission
	 * @throws Exception If a stored date cannot be parsed.
	 */
	private static function hydrate_anonymized( Epicformbuilder_Models_Submission $submission, array $row ): Epicformbuilder_Models_Submission {
		$submission->anonymized_utc = empty( $row['response_anonymized_utc'] ) ? null : new DateTime( $row['response_anonymized_utc'], new DateTimeZone( 'UTC' ) );

		return $submission;
	}

	/**
	 * Extra SELECT columns for the spam state, or nothing on the old schema.
	 *
	 * @return string
	 */
	private static function spam_select(): string {
		return self::spam_columns_exist()
			? ', rsp.spam_utc AS response_spam_utc, rsp.spam_reason AS response_spam_reason, rsp.spam_files_kept_utc AS response_spam_files_kept_utc'
			: '';
	}

	/**
	 * Predicate that keeps spam out of an inbox read, or nothing on the old
	 * schema (where nothing can be spam).
	 *
	 * @return string
	 */
	private static function inbox_predicate(): string {
		return self::spam_columns_exist() ? ' AND rsp.spam_utc IS NULL' : '';
	}

	/**
	 * Copies the spam state of a row onto its submission model.
	 *
	 * @param Epicformbuilder_Models_Submission $submission Submission built from the row.
	 * @param array                             $row        Row selected with spam_select().
	 *
	 * @return Epicformbuilder_Models_Submission
	 * @throws Exception If a stored date cannot be parsed.
	 */
	private static function hydrate_spam( Epicformbuilder_Models_Submission $submission, array $row ): Epicformbuilder_Models_Submission {
		$utc = new DateTimeZone( 'UTC' );

		$submission->spam_utc            = empty( $row['response_spam_utc'] ) ? null : new DateTime( $row['response_spam_utc'], $utc );
		$submission->spam_reason         = $submission->spam_utc && isset( $row['response_spam_reason'] ) ? (string) $row['response_spam_reason'] : null;
		$submission->spam_files_kept_utc = empty( $row['response_spam_files_kept_utc'] ) ? null : new DateTime( $row['response_spam_files_kept_utc'], $utc );

		// An inbox entry's note that its captcha couldn't be checked.
		$note                          = ! $submission->spam_utc && isset( $row['response_spam_reason'] ) ? (string) $row['response_spam_reason'] : '';
		$submission->captcha_unchecked = 0 === strpos( $note, self::UNCHECKED_PREFIX ) ? substr( $note, strlen( self::UNCHECKED_PREFIX ) ) : null;

		return $submission;
	}

	/**
	 * @param string $uid
	 *
	 * @return array{"form": Epicformbuilder_Models_Form, "submission": Epicformbuilder_Models_Submission}
	 * @throws Exception
	 */
	public function get( string $uid ): array {
		$spam = self::spam_select() . self::limit_select() . self::anonymized_select();

		// Spam entries are included: the entry page shows them, and the
		// create handler's replay guard must see them too.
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
				{$spam}
			FROM {epicforms_submissions rsp}
			LEFT JOIN {epicforms_forms frm} ON rsp.form_uid = frm.uid AND rsp.revision = frm.revision AND {owner frm}
			WHERE {owner rsp} AND rsp.uid = %s AND rsp.is_deleted = 0
			LIMIT 1
		";

		$data = Epicformbuilder_Db::get_row( $sql, [ $uid ] );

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

			self::hydrate_spam( $submission, $data );
			self::hydrate_limits( $submission, $data );
			self::hydrate_anonymized( $submission, $data );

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
	 * Entries sent from the WordPress account that uses this address are found
	 * too (since 1.3.0), through their user_id, and skip the identity-field
	 * check: the account is the proof.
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

		$anonymized_predicate = self::anonymized_column_exists() ? 'rsp.anonymized_utc IS NULL AND ' : '';

		// No spam predicate: a spam entry is still stored personal data, so
		// privacy exports and erasures must find it.
		$spam = self::spam_select() . self::limit_select() . self::anonymized_select();

		// An entry also belongs to the person whose account sent it, whether
		// or not the form asked for an email address (since 1.3.0). One OR in
		// the same query, so a row matching both ways is still one row and
		// the paging contract does not change.
		$user    = self::limit_columns_exist() ? get_user_by( 'email', $email ) : false;
		$user_id = $user ? (int) $user->ID : 0;
		$match   = $user_id > 0 ? '(rsp.json LIKE %s OR rsp.user_id = %d)' : 'rsp.json LIKE %s';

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
				{$spam}
			FROM {epicforms_submissions rsp}
			LEFT JOIN {epicforms_forms frm} ON rsp.form_uid = frm.uid AND rsp.revision = frm.revision AND {owner frm}
			WHERE {owner rsp} AND {$anonymized_predicate}{$match}
			ORDER BY rsp.created_utc ASC, rsp.uid ASC
			LIMIT %d OFFSET %d
		";

		// esc_like() first: an address containing _ or % would otherwise act
		// as a LIKE wildcard and match submissions belonging to other people.
		$args = [ '%' . $wpdb->esc_like( $email ) . '%' ];

		if ( $user_id > 0 ) {
			$args[] = $user_id;
		}

		$args[] = $limit;
		$args[] = $offset;

		$rows = (array) Epicformbuilder_Db::get_results( $sql, $args );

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

			self::hydrate_spam( $submission, $row );
			self::hydrate_limits( $submission, $row );
			self::hydrate_anonymized( $submission, $row );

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

			// Sent from the account: theirs, whatever the answers hold.
			$by_account = $user_id > 0 && $user_id === (int) $submission->user_id;

			if ( ! $by_account && ! self::holds_email_in_identity_field( $form, $submission, $email ) ) {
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
	 * Inbox submissions of one form, newest first. Spam is left out.
	 *
	 * @param string $form_uid Form UID.
	 * @param int    $start    Offset.
	 * @param int    $limit    Page size.
	 *
	 * @return array uid => [ 'form' => ..., 'submission' => ... ]
	 * @throws Exception If a stored date cannot be parsed.
	 */
	public function all( string $form_uid, int $start = 0, int $limit = self::DEFAULT_LIMIT ) : array {
		return $this->page( $form_uid, false, $start, $limit );
	}

	/**
	 * Inbox submissions of every form, newest first. Spam is left out.
	 *
	 * @param int $start Offset.
	 * @param int $limit Page size.
	 *
	 * @return array uid => [ 'form' => ..., 'submission' => ... ]
	 * @throws Exception If a stored date cannot be parsed.
	 */
	public function get_recent( int $start, int $limit ) {
		return $this->page( null, false, $start, $limit );
	}

	/**
	 * The spam folder, newest first: one form's, or every form's.
	 *
	 * @since 1.2.0
	 *
	 * @param string|null $form_uid Form UID, or null for every form.
	 * @param int         $start    Offset.
	 * @param int         $limit    Page size.
	 *
	 * @return array uid => [ 'form' => ..., 'submission' => ... ]
	 * @throws Exception If a stored date cannot be parsed.
	 */
	public function spam( ?string $form_uid, int $start = 0, int $limit = self::DEFAULT_LIMIT ): array {
		if ( ! self::spam_columns_exist() ) {
			return [];
		}

		return $this->page( $form_uid, true, $start, $limit );
	}

	/**
	 * How many entries the spam folder holds: one form's, or every form's.
	 *
	 * @since 1.2.0
	 *
	 * @param string|null $form_uid Form UID, or null for every form.
	 *
	 * @return int
	 */
	public function count_spam( ?string $form_uid = null ): int {
		if ( ! self::spam_columns_exist() ) {
			return 0;
		}

		$where = 'rsp.spam_utc IS NOT NULL AND rsp.is_deleted = 0';
		$args  = [];

		if ( null !== $form_uid ) {
			$where .= ' AND rsp.form_uid = %s';
			$args[] = $form_uid;
		}

		return (int) Epicformbuilder_Db::get_var( "SELECT COUNT(*) FROM {epicforms_submissions rsp} WHERE {owner rsp} AND {$where}", $args );
	}

	/**
	 * How many of one form's entries that arrived in a span are in the spam
	 * folder (deleted ones aside).
	 *
	 * @since 1.7.0
	 *
	 * @param string $form_uid  Form UID.
	 * @param string $start_utc First moment counted (inclusive), `Y-m-d H:i:s` UTC.
	 * @param string $end_utc   First moment not counted (exclusive).
	 *
	 * @return int
	 */
	public function count_spam_between( string $form_uid, string $start_utc, string $end_utc ): int {
		if ( ! self::spam_columns_exist() ) {
			return 0;
		}

		return (int) Epicformbuilder_Db::get_var(
			'SELECT COUNT(*) FROM {epicforms_submissions rsp} WHERE {owner rsp} AND rsp.is_deleted = 0 AND rsp.spam_utc IS NOT NULL AND rsp.form_uid = %s AND rsp.created_utc >= %s AND rsp.created_utc < %s',
			[ $form_uid, $start_utc, $end_utc ]
		);
	}

	/**
	 * How many inbox entries nobody has opened yet, across the owner's forms.
	 *
	 * @since 1.7.0
	 *
	 * @return int
	 */
	public function count_unread(): int {
		$inbox = self::inbox_predicate();

		return (int) Epicformbuilder_Db::get_var( "SELECT COUNT(*) FROM {epicforms_submissions rsp} WHERE {owner rsp} AND rsp.is_deleted = 0 AND rsp.viewed_utc IS NULL{$inbox}" );
	}

	/**
	 * How many inbox entries arrived in a span, across the owner's forms.
	 *
	 * @since 1.7.0
	 *
	 * @param string $start_utc First moment counted (inclusive), `Y-m-d H:i:s` UTC.
	 * @param string $end_utc   First moment not counted (exclusive).
	 *
	 * @return int
	 */
	public function count_created_between( string $start_utc, string $end_utc ): int {
		$inbox = self::inbox_predicate();

		return (int) Epicformbuilder_Db::get_var(
			"SELECT COUNT(*) FROM {epicforms_submissions rsp} WHERE {owner rsp} AND rsp.is_deleted = 0 AND rsp.created_utc >= %s AND rsp.created_utc < %s{$inbox}",
			[ $start_utc, $end_utc ]
		);
	}

	/**
	 * Unread inbox entries and the newest inbox entry of each form, in one query.
	 *
	 * @since 1.7.0
	 *
	 * @param string[] $form_uids Form UIDs.
	 *
	 * @return array<string, array{unread:int, last:?int}> Every asked form, `last` a UTC timestamp or null.
	 */
	public function per_form_summary( array $form_uids ): array {
		$form_uids = array_values( array_unique( array_map( 'strval', $form_uids ) ) );
		$summary   = [];

		foreach ( $form_uids as $uid ) {
			$summary[ $uid ] = [
				'unread' => 0,
				'last'   => null,
			];
		}

		if ( [] === $form_uids ) {
			return $summary;
		}

		$inbox        = self::inbox_predicate();
		$placeholders = implode( ', ', array_fill( 0, count( $form_uids ), '%s' ) );
		$rows         = Epicformbuilder_Db::get_results(
			"SELECT rsp.form_uid, SUM(CASE WHEN rsp.viewed_utc IS NULL THEN 1 ELSE 0 END) AS unread, MAX(rsp.created_utc) AS last
			FROM {epicforms_submissions rsp}
			WHERE {owner rsp} AND rsp.is_deleted = 0 AND rsp.form_uid IN ({$placeholders}){$inbox}
			GROUP BY rsp.form_uid",
			$form_uids
		);

		foreach ( (array) $rows as $row ) {
			if ( ! isset( $summary[ $row['form_uid'] ] ) ) {
				continue;
			}

			$last = null === $row['last'] ? false : DateTime::createFromFormat( 'Y-m-d H:i:s', (string) $row['last'], new DateTimeZone( 'UTC' ) );

			$summary[ $row['form_uid'] ] = [
				'unread' => (int) $row['unread'],
				'last'   => false === $last ? null : $last->getTimestamp(),
			];
		}

		return $summary;
	}

	/**
	 * One page of submissions with their forms, newest first.
	 *
	 * @param string|null $form_uid Form UID, or null for every form.
	 * @param bool        $spam     True for the spam folder, false for the inbox.
	 * @param int         $start    Offset.
	 * @param int         $limit    Page size.
	 *
	 * @return array uid => [ 'form' => ..., 'submission' => ... ]
	 * @throws Exception If a stored date cannot be parsed.
	 */
	private function page( ?string $form_uid, bool $spam, int $start, int $limit ): array {
		$columns = self::spam_select() . self::limit_select() . self::anonymized_select();

		$where = 'rsp.is_deleted = 0';
		$args  = [];

		if ( null !== $form_uid ) {
			$where .= ' AND rsp.form_uid = %s';
			$args[] = $form_uid;
		}

		$where .= $spam ? ' AND rsp.spam_utc IS NOT NULL' : self::inbox_predicate();

		array_push( $args, $start, $limit );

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
			    {$columns}
			FROM {epicforms_submissions rsp}
			LEFT JOIN {epicforms_forms frm} ON rsp.form_uid = frm.uid AND rsp.revision = frm.revision AND {owner frm}
			WHERE {owner rsp} AND {$where}
			ORDER BY rsp.created_utc DESC
			LIMIT %d, %d
		";

		$rows = Epicformbuilder_Db::get_results( $sql, $args );

		$submissions = [];

		foreach ( (array) $rows as $data ) {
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

			self::hydrate_spam( $submission, $data );
			self::hydrate_limits( $submission, $data );
			self::hydrate_anonymized( $submission, $data );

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
	 * @since 1.7.0 Takes the first and last moment, not whole UTC days.
	 *
	 * @param string            $form Form UID.
	 * @param DateTimeInterface $from First moment (inclusive).
	 * @param DateTimeInterface $to   Last moment (inclusive).
	 * @return Generator Submissions.
	 * @throws Exception If date time could not be created.
	 */
	public function get_by_form_in_range( string $form, DateTimeInterface $from, DateTimeInterface $to ): Generator {
		$form_uid = $form; // $form is reused for each row's form model below.
		$batch    = 500;
		$cursor   = null;
		$inbox    = self::inbox_predicate(); // Exports never include spam.
		$limits   = self::limit_select() . self::anonymized_select();

		// Read in keyset-paginated batches, newest first, so a large export
		// never holds every row in memory. The (created_utc, uid) cursor stays
		// stable while new submissions arrive, unlike an OFFSET.
		do {
			$after  = '';
			$values = [ $form_uid, gmdate( 'Y-m-d H:i:s', $from->getTimestamp() ), gmdate( 'Y-m-d H:i:s', $to->getTimestamp() ) ];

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
					{$limits}
				FROM {epicforms_submissions rsp}
				LEFT JOIN {epicforms_forms frm} ON rsp.form_uid = frm.uid AND rsp.revision = frm.revision AND {owner frm}
				WHERE
					{owner rsp}
					AND rsp.form_uid = %s
					AND rsp.created_utc BETWEEN %s AND %s
					AND rsp.is_deleted = 0
					{$inbox}
					{$after}
				ORDER BY rsp.created_utc DESC, rsp.uid DESC
				LIMIT %d
			";

			$rows    = (array) Epicformbuilder_Db::get_results( $sql, $values );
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

				self::hydrate_limits( $submission, $row );
				self::hydrate_anonymized( $submission, $row );

				// A locked entry (epicforms_submission_locked) is exported without its answers.
				$submission = Epicformbuilder_Services_Submission_Lock::guard( $submission );

				yield array_reduce(
					$form->json->steps,
					function ( $acc, $step ) use ( $submission ) {
						return array_reduce(
							$step->fields,
							function ( $acc, Epicformbuilder_Models_Form_Json_Field $field ) use ( $submission ) {
								$data = [
									'id'         => $field->id,
									'component'  => $field->component,
									'label'      => $field->label,
									'required'   => $field->required,
									'options'    => $field->options ?? [],
									'value'      => $submission->json[ $field->id ] ?? '',
									// Since 1.2.0: lets the export link uploaded files.
									'submission' => $submission->uid,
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
	 * @since 1.7.0 Takes the first and last moment, not whole UTC days.
	 *
	 * @param string            $form Form UID.
	 * @param DateTimeInterface $from First moment (inclusive).
	 * @param DateTimeInterface $to   Last moment (inclusive).
	 *
	 * @return int Number of submissions in range.
	 * @throws Exception If date time could not be created.
	 */
	public function get_number_of_submissions_in_range( string $form, DateTimeInterface $from, DateTimeInterface $to ): int {
		$inbox = self::inbox_predicate();

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = /** @lang MySQL SQL */ "
			SELECT
				COUNT(rsp.uid)
			FROM {epicforms_submissions rsp}
			WHERE
				{owner rsp}
				AND rsp.form_uid = %s
				AND rsp.created_utc BETWEEN %s AND %s
				AND rsp.is_deleted = 0
				{$inbox}
		";

		return intval(
			Epicformbuilder_Db::get_var(
				$sql,
				[
					$form,
					gmdate( 'Y-m-d H:i:s', $from->getTimestamp() ),
					gmdate( 'Y-m-d H:i:s', $to->getTimestamp() ),
				]
			) ?? 0
		);
	}

	/**
	 * Insert or update a submission.
	 *
	 * @param Epicformbuilder_Models_Submission|Epicformbuilder_Model $data Submission object.
	 *
	 * @return bool
	 */
	public function upsert( Epicformbuilder_Models_Submission $data ): bool {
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

		/*
		 * A new row can be born in the spam folder. Never touched on the
		 * duplicate-key path: moving an entry in or out of the folder is
		 * mark_spam() / clear_spam(), not a re-save. Both values go through
		 * prepare() below; on the old schema the columns are left out and
		 * the submission lands in the inbox, as before this release.
		 */
		$spam_columns = '';
		$spam_values  = '';
		$spam_args    = [];

		if ( null !== $data->spam_utc && self::spam_columns_exist() ) {
			$spam_columns = ', `spam_utc`, `spam_reason`';
			$spam_values  = ', %s, %s';
			$spam_args    = [ $data->spam_utc->format( 'Y-m-d H:i:s' ), (string) $data->spam_reason ];
		} elseif ( null !== $data->captcha_unchecked && '' !== $data->captcha_unchecked && self::spam_columns_exist() ) {
			// An inbox entry whose captcha couldn't be checked keeps a note
			// in the reason column; spam_utc stays null, so it is no spam.
			$spam_columns = ', `spam_reason`';
			$spam_values  = ', %s';
			$spam_args    = [ substr( self::UNCHECKED_PREFIX . sanitize_key( $data->captcha_unchecked ), 0, 32 ) ];
		}

		/*
		 * Who sent the entry, and whether it was stored over a limit. Like the
		 * spam state, only a new row gets them. NULLIF() turns prepare()'s
		 * rendering of a PHP null (0 or '') back into a real NULL.
		 */
		$limit_columns = '';
		$limit_values  = '';
		$limit_args    = [];

		if ( self::limit_columns_exist() ) {
			$limit_columns = ', `user_id`, `email`, `over_limit_utc`';
			$limit_values  = ', NULLIF(%d, 0), NULLIF(%s, %s), NULLIF(%s, %s)';
			$limit_args    = [
				(int) $data->user_id,
				(string) $data->email,
				'',
				null === $data->over_limit_utc ? '' : $data->over_limit_utc->format( 'Y-m-d H:i:s' ),
				'',
			];
		}

		/*
		 * The serials count the current owner's month only: the source table
		 * has its own alias and owner condition. On a duplicate key, {set}
		 * writes the new json and viewed_utc only into the owner's own row
		 * (VALUES() is what this INSERT would have stored), so a uid that
		 * belongs to another owner is left alone.
		 */
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = /** @lang MySQL SQL */ "
			INSERT INTO {epicforms_submissions}
			(
				{owner_col}`uid`,
				`form_uid`,
				`revision`,
				`json`,
				`is_deleted`,
				`viewed_utc`,
				`created_utc`,
				`serial_monthly_form_total`,
				`serial_monthly_total`
				{$spam_columns}
				{$limit_columns}
			)
			SELECT
				{owner_value}%s,
				%s,
				%d,
				%s,
				%d,
				NULLIF(%s, %s),
				%s,
				1 + COALESCE(SUM(CASE WHEN src.form_uid = %s THEN 1 ELSE 0 END), 0),
				1 + COUNT(*)
				{$spam_values}
				{$limit_values}
			FROM {epicforms_submissions src}
			WHERE
				{owner src}
				AND src.created_utc >= %s
				AND src.created_utc < %s
			ON DUPLICATE KEY UPDATE
				{set json},
				{set viewed_utc}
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

		return (bool) Epicformbuilder_Db::query(
			$sql,
			array_merge(
				[
					$data->uid,
					$data->form_uid,
					$data->revision,
					$json,
					0,
					(string) $viewed,
					'',
					$data->created_utc->format( 'Y-m-d H:i:s' ),
					$data->form_uid,
				],
				$spam_args,
				$limit_args,
				[
					$month_start->format( 'Y-m-d H:i:s' ),
					$month_end->format( 'Y-m-d H:i:s' ),
				]
			)
		);
	}

	/**
	 * How many entries a form has stored.
	 *
	 * Spam counts (it is stored, and only frees its spot once purged);
	 * deleted entries do not.
	 *
	 * @since 1.3.0
	 *
	 * @param string      $form_uid  Form UID.
	 * @param string|null $start_utc First moment counted (inclusive), `Y-m-d H:i:s` UTC; null for no lower bound.
	 * @param string|null $end_utc   First moment not counted (exclusive); null for no upper bound.
	 *
	 * @return int
	 */
	public function count_entries( string $form_uid, ?string $start_utc = null, ?string $end_utc = null ): int {
		$where = 'form_uid = %s AND is_deleted = 0';
		$args  = [ $form_uid ];

		if ( null !== $start_utc ) {
			$where .= ' AND created_utc >= %s';
			$args[] = $start_utc;
		}

		if ( null !== $end_utc ) {
			$where .= ' AND created_utc < %s';
			$args[] = $end_utc;
		}

		return (int) Epicformbuilder_Db::get_var( "SELECT COUNT(*) FROM {epicforms_submissions} WHERE {owner} AND {$where}", $args );
	}

	/**
	 * How many entries one person has stored in a form.
	 *
	 * A signed-in user is counted by their user ID; a guest by their email.
	 * With neither there is no one to count, so it is 0.
	 *
	 * @since 1.3.0
	 *
	 * @param string      $form_uid  Form UID.
	 * @param int         $user_id   Signed-in user ID, or 0 for a guest.
	 * @param string      $email     The guest's normalized email, or ''.
	 * @param string|null $start_utc First moment counted (inclusive), `Y-m-d H:i:s` UTC; null for no lower bound.
	 * @param string|null $end_utc   First moment not counted (exclusive); null for no upper bound.
	 *
	 * @return int
	 */
	public function count_person_entries( string $form_uid, int $user_id, string $email, ?string $start_utc = null, ?string $end_utc = null ): int {
		if ( ! self::limit_columns_exist() ) {
			return 0;
		}

		$where = 'form_uid = %s AND is_deleted = 0';
		$args  = [ $form_uid ];

		if ( $user_id > 0 ) {
			$where .= ' AND user_id = %d';
			$args[] = $user_id;
		} elseif ( '' !== $email ) {
			$where .= ' AND email = %s';
			$args[] = $email;
		} else {
			return 0;
		}

		if ( null !== $start_utc ) {
			$where .= ' AND created_utc >= %s';
			$args[] = $start_utc;
		}

		if ( null !== $end_utc ) {
			$where .= ' AND created_utc < %s';
			$args[] = $end_utc;
		}

		return (int) Epicformbuilder_Db::get_var( "SELECT COUNT(*) FROM {epicforms_submissions} WHERE {owner} AND {$where}", $args );
	}

	/**
	 * Stores the sender's email on a batch of a form's existing entries.
	 *
	 * Used when an owner turns on a per-person limit identified by an Email
	 * field, so entries sent before then count too. Rows are walked in `uid`
	 * order; call again with the offset advanced by the returned count until
	 * it returns 0. An entry whose answer is missing, not a string, not a valid
	 * email or too long for the column gets a NULL email, so a changed field
	 * leaves nothing stale behind.
	 *
	 * @since 1.3.0
	 *
	 * @param string $form_uid Form UID.
	 * @param string $field_id The Email field whose answer identifies the sender.
	 * @param int    $offset   How many of the form's rows (by uid) were already processed.
	 * @param int    $batch    How many rows to process.
	 *
	 * @return int Rows processed.
	 */
	public function fill_person_email( string $form_uid, string $field_id, int $offset, int $batch ): int {
		if ( ! self::limit_columns_exist() ) {
			return 0;
		}

		$rows = Epicformbuilder_Db::get_results(
			'SELECT uid, json, email FROM {epicforms_submissions} WHERE {owner} AND form_uid = %s ORDER BY uid ASC LIMIT %d OFFSET %d',
			[ $form_uid, $batch, $offset ]
		);

		foreach ( (array) $rows as $row ) {
			$answers = json_decode( (string) $row['json'], true );
			$value   = is_array( $answers ) ? ( $answers[ $field_id ] ?? null ) : null;
			$email   = is_string( $value ) ? strtolower( trim( $value ) ) : '';

			// The column is varchar(191). An answer that can't identify the sender clears a stale email (the owner may have chosen another field).
			if ( '' === $email || strlen( $email ) > 191 || false === is_email( $email ) ) {
				$email = null;
			}

			if ( ( $row['email'] ?? null ) === $email ) {
				continue;
			}

			Epicformbuilder_Db::update( self::$table, [ 'email' => $email ], [ 'uid' => $row['uid'] ] );
		}

		return count( (array) $rows );
	}

	/**
	 * Detaches a user from every entry they sent (their account is going).
	 *
	 * WordPress users belong to the whole install, so this clears the user
	 * from every owner's entries (since 1.6.0, inside across_owners()); it
	 * works whatever the current owner is, or when it can't be told. Only
	 * user_id changes: a row keeps its owner.
	 *
	 * @since 1.3.0
	 *
	 * @param int $user_id User ID.
	 *
	 * @return int Entries changed.
	 */
	public function clear_user( int $user_id ): int {
		if ( ! self::limit_columns_exist() ) {
			return 0;
		}

		return (int) Epicformbuilder_Owner::across_owners(
			static function () use ( $user_id ) {
				return Epicformbuilder_Db::update( self::$table, [ 'user_id' => null ], [ 'user_id' => $user_id ] );
			}
		);
	}

	/**
	 * Mark submission is deleted not really deleting it.
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return bool True if submission is deleted, false otherwise.
	 */
	public function delete( string $uid ): bool {
		$deleted = 1 === Epicformbuilder_Db::update( static::$table, [ 'is_deleted' => 1 ], [ 'uid' => $uid ] );

		if ( $deleted ) {
			// Its email status rows go with it (since 1.2.0).
			Epicformbuilder_Services_Action_Log::forget( $uid );
		}

		return $deleted;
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
		// Who sent the entry goes with the answers (since 1.3.0).
		$person = self::limit_columns_exist() ? ', user_id = NULL, email = NULL' : '';

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = /** @lang MySQL SQL */ "
			UPDATE {epicforms_submissions}
			SET
				json = %s,
				anonymized_utc = COALESCE(anonymized_utc, %s)
				{$person}
			WHERE
				{owner}
				AND uid = %s
		";

		$updated = Epicformbuilder_Db::query( $sql, [ (string) wp_json_encode( $json ), gmdate( 'Y-m-d H:i:s' ), $uid ] );

		if ( false === $updated ) {
			return false;
		}

		// The update returns 0 both for "no such row" and for "row already
		// had these values". Confirm the row exists so an idempotent second
		// erasure still reports success.
		return (bool) Epicformbuilder_Db::get_var( 'SELECT COUNT(*) FROM {epicforms_submissions} WHERE {owner} AND uid = %s', [ $uid ] );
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
		$viewed_at = ( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) )->format( 'Y-m-d H:i:s' );

		return 1 === Epicformbuilder_Db::update( static::$table, [ 'viewed_utc' => $viewed_at ], [ 'uid' => $uid ] );
	}

	/**
	 * Moves an inbox entry to the spam folder.
	 *
	 * Conditional on the entry not already being spam, so a second call
	 * cannot overwrite the first reason.
	 *
	 * @since 1.2.0
	 *
	 * @param string $uid    Submission UID.
	 * @param string $reason Why (at most 32 characters are kept).
	 *
	 * @return bool True when the entry moved.
	 */
	public function mark_spam( string $uid, string $reason ): bool {
		if ( ! self::spam_columns_exist() ) {
			return false;
		}

		$moved = 1 === Epicformbuilder_Db::query(
			'UPDATE {epicforms_submissions} SET spam_utc = %s, spam_reason = %s, spam_files_kept_utc = NULL WHERE {owner} AND uid = %s AND spam_utc IS NULL AND is_deleted = 0',
			[ gmdate( 'Y-m-d H:i:s' ), substr( $reason, 0, 32 ), $uid ]
		);

		return $moved;
	}

	/**
	 * Moves a spam entry back to the inbox.
	 *
	 * Conditional on the entry being spam, and reports whether this call is
	 * the one that moved it: two "Not spam" clicks at once must not both go
	 * on to send the notifications.
	 *
	 * @since 1.2.0
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return bool True when this call moved the entry.
	 */
	public function clear_spam( string $uid ): bool {
		if ( ! self::spam_columns_exist() ) {
			return false;
		}

		$moved = 1 === Epicformbuilder_Db::query(
			'UPDATE {epicforms_submissions} SET spam_utc = NULL, spam_reason = NULL, spam_files_kept_utc = NULL WHERE {owner} AND uid = %s AND spam_utc IS NOT NULL',
			[ $uid ]
		);

		return $moved;
	}

	/**
	 * Records that removing a spam entry left uploaded files behind.
	 *
	 * Such an entry stays (it is the only record of where the files are)
	 * and drops out of the retention purge, so it cannot block the rest.
	 *
	 * @since 1.2.0
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return bool
	 */
	public function mark_spam_files_kept( string $uid ): bool {
		if ( ! self::spam_columns_exist() ) {
			return false;
		}

		return false !== Epicformbuilder_Db::query(
			'UPDATE {epicforms_submissions} SET spam_files_kept_utc = %s WHERE {owner} AND uid = %s AND spam_utc IS NOT NULL',
			[ gmdate( 'Y-m-d H:i:s' ), $uid ]
		);
	}

	/**
	 * Permanently deletes a row. Unlike delete(), nothing is kept.
	 *
	 * Only for the spam folder, through Epicformbuilder_Services_Spam_Folder,
	 * which deals with the entry's uploaded files first.
	 *
	 * @since 1.2.0
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return bool True when a row was deleted.
	 */
	public function remove( string $uid ): bool {
		$removed = 1 === Epicformbuilder_Db::delete( static::$table, [ 'uid' => $uid ] );

		if ( $removed ) {
			Epicformbuilder_Services_Action_Log::forget( $uid );
		}

		return $removed;
	}

	/**
	 * The owners, after one, that have spam entries the purge may look at
	 * (any age: each owner's retention decides), in owner order.
	 *
	 * Reads across owners, for the maintenance job that then purges as each.
	 * Owner '' is never listed: it sorts first, so the job handles it apart.
	 *
	 * @since 1.6.0
	 *
	 * @param string $after The last owner done ('' for the start).
	 * @param int    $limit How many owners at most.
	 *
	 * @return string[] Owners.
	 */
	public function spam_purge_owners( string $after, int $limit ): array {
		if ( ! self::spam_columns_exist() ) {
			return [];
		}

		return Epicformbuilder_Owner::across_owners(
			static function () use ( $after, $limit ): array {
				$sql = 'SELECT DISTINCT {owner_select} AS spam_owner FROM {epicforms_submissions} WHERE {owner} AND spam_utc IS NOT NULL AND spam_files_kept_utc IS NULL AND {owner_after} ORDER BY {owner_select} LIMIT %d';

				return array_map( 'strval', (array) Epicformbuilder_Db::get_col( $sql, [ $after, $limit ] ) );
			}
		);
	}

	/**
	 * Spam entries that went to the folder before a moment, oldest first.
	 *
	 * Entries whose files could not be removed are left out, so a stuck row
	 * can never fill every batch.
	 *
	 * @since 1.2.0
	 *
	 * @param DateTimeInterface $before Cut-off (UTC).
	 * @param int               $limit  Batch size.
	 *
	 * @return string[] Submission UIDs.
	 */
	public function expired_spam_uids( DateTimeInterface $before, int $limit ): array {
		if ( ! self::spam_columns_exist() ) {
			return [];
		}

		$sql = 'SELECT uid FROM {epicforms_submissions} WHERE {owner} AND spam_utc IS NOT NULL AND spam_utc < %s AND spam_files_kept_utc IS NULL ORDER BY spam_utc ASC LIMIT %d';

		return array_map( 'strval', (array) Epicformbuilder_Db::get_col( $sql, [ $before->format( 'Y-m-d H:i:s' ), $limit ] ) );
	}

	/**
	 * Spam entries of one form, or of every form, oldest first, leaving out
	 * entries whose files could not be removed last time (the owner retries
	 * those one by one).
	 *
	 * @since 1.2.0
	 *
	 * @param string|null $form_uid Form UID, or null for every form.
	 * @param int         $limit    Batch size.
	 *
	 * @return string[] Submission UIDs.
	 */
	public function spam_uids( ?string $form_uid, int $limit ): array {
		if ( ! self::spam_columns_exist() ) {
			return [];
		}

		$where = 'spam_utc IS NOT NULL AND spam_files_kept_utc IS NULL';
		$args  = [];

		if ( null !== $form_uid ) {
			$where .= ' AND form_uid = %s';
			$args[] = $form_uid;
		}

		$args[] = $limit;

		$sql = "SELECT uid FROM {epicforms_submissions} WHERE {owner} AND {$where} ORDER BY spam_utc ASC LIMIT %d";

		return array_map( 'strval', (array) Epicformbuilder_Db::get_col( $sql, $args ) );
	}
}
