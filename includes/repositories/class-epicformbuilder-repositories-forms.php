<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-repository.php';

class Epicformbuilder_Repositories_Forms implements Epicformbuilder_Repository {

	/** @var int default MySQL query limit */
	public const DEFAULT_LIMIT = 5;

	/**
	 * Database table name.
	 *
	 * @var string
	 */
	public static string $table = 'epicforms_forms';

	private Epicformbuilder_Factories_Form $form_factory;

	public function __construct( Epicformbuilder_Factories_Form $form_factory ) {
		$this->form_factory = $form_factory;
	}

	/**
	 * Get all forms of revision and version for
	 * which there are submissions present in range
	 *
	 * Returns generator since some spam accounts
	 * have 10th thousands of forms created
	 *
	 * @param string $form
	 * @param DateTime $from
	 * @param DateTime $to
	 * @return Generator
	 * @throws Exception
	 */
	public function get_form_revisions_by_submissions_in_range( string $form, DateTime $from, DateTime $to ): Generator {
		global $wpdb;

		$table_forms       = $wpdb->prefix . self::$table;
		$table_submissions = $wpdb->prefix . Epicformbuilder_Repositories_Submissions::$table;

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = /** @lang MySQL SQL */ "
			SELECT
				frm.uid,
				frm.revision,
				frm.json,
				frm.created_utc,
				frm.updated_utc
			FROM {$table_forms} AS frm
			LEFT JOIN {$table_submissions} AS rsp ON rsp.form_uid = frm.uid AND rsp.revision = frm.revision
			WHERE
				rsp.form_uid = %s
				AND rsp.created_utc BETWEEN %s AND %s
				AND rsp.is_deleted = 0
				AND frm.is_deleted = 0
			GROUP BY frm.uid, frm.revision
			ORDER BY frm.created_utc DESC
		";

		// One row per form revision that has submissions in range: a handful,
		// so a single buffered read is fine.
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $form, $from->format( 'Y-m-d 00:00:00' ), $to->format( 'Y-m-d 23:59:59' ) ), ARRAY_A );

		foreach ( $rows as $row ) {
			$form = $this->form_factory->form(
				$row['uid'],
				intval( $row['revision'] ),
				$row['json'],
				0,
				$row['created_utc'],
				$row['updated_utc']
			);

			yield array_reduce(
				$form->json->steps,
				function ( $acc, $step ) {
					return array_reduce(
						$step->fields,
						function ( $acc, Epicformbuilder_Models_Form_Json_Field $field ) {
							$data = [
								'id'        => $field->id,
								'component' => $field->component,
								'label'     => $field->label,
							];
							$acc[ $field->id ] = $data;
							return $acc;
						},
						$acc
					);
				},
				[]
			);
		}
	}

	/**
	 * @param string $uid
	 * @return Epicformbuilder_Models_Forms|Epicformbuilder_Models_Form|Epicformbuilder_Models_No_Form
	 * @throws Exception
	 */
	public function get( string $uid ): Epicformbuilder_Models_Forms {
		global $wpdb;

		$form = wp_cache_get( $uid, 'epicforms_forms' );
		if ( false !== $form ) {
			return $form;
		}

		$table = $wpdb->prefix . self::$table;
		$sql   = /** @lang MySQL SQL */ "
			SELECT
				uid,
				revision,
				`json`,
				is_deleted,
				created_utc,
				updated_utc
			FROM {$table}
			WHERE
				uid = %s
			ORDER BY revision DESC
			LIMIT 1
		";

		$data = $wpdb->get_row( $wpdb->prepare( $sql, $uid ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		if ( null === $data ) {
			$form = new Epicformbuilder_Models_No_Form( $uid );
		} else {
			$form = $this->form_factory->form(
				$data['uid'],
				intval( $data['revision'] ),
				$data['json'],
				intval( $data['is_deleted'] ),
				$data['created_utc'],
				$data['updated_utc']
			);
		}

		wp_cache_set( $uid, $form, 'epicforms_forms', MINUTE_IN_SECONDS * 10 );

		return $form;
	}

	/**
	 * @param Epicformbuilder_Models_Forms $form
	 *
	 * @return bool
	 */
	public function upsert( Epicformbuilder_Models_Forms $form ): bool {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;
		$sql   = /** @lang MySQL SQL */ "
			INSERT INTO {$table}
			SET
				uid = %s,
				revision = %d,
				`json` = NULLIF(%s, ''),
				is_deleted = %d,
				created_utc = %s,
				updated_utc = %s
			ON DUPLICATE KEY UPDATE
				`json` = NULLIF(%s, ''),
				is_deleted = %d,
				updated_utc = %s
		";
		/* Cast bool false to empty string. */
		$json = (string) json_encode( $form->json, JSON_UNESCAPED_SLASHES );
		$sql  = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql,
			$form->uid,
			$form->revision,
			$json,
			$form->is_deleted,
			$form->created_utc->format( 'Y-m-d H:i:s' ),
			$form->updated_utc->format( 'Y-m-d H:i:s' ),
			$json,
			$form->is_deleted,
			$form->updated_utc->format( 'Y-m-d H:i:s' )
		);

		wp_cache_delete( $form->uid, 'epicforms_forms' );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (bool) $wpdb->query( $sql );
	}

	/**
	 * Returns the number of published forms ignoring same forms but of different revisions.
	 *
	 * @return int
	 */
	public function get_number_of_published_forms(): int {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;
		$sql   = "SELECT COUNT(DISTINCT uid) FROM {$table}";

		return intval( $wpdb->get_var( $sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Returns the raw JSON of published forms of the latest revision,
	 * without hydrating them, oldest first.
	 *
	 * @since 1.2.0
	 *
	 * @param int $start Offset to start from.
	 * @param int $limit Number of forms to return.
	 *
	 * @return array<string, string> Form uid => stored JSON.
	 */
	public function published_json( int $start = 0, int $limit = 100 ): array {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort, Generic.Formatting.MultipleStatementAlignment
		$sql = /** @lang MySQL SQL */ "
			SELECT
				ef.uid,
				ef.json
			FROM {$table} ef
			INNER JOIN (
				SELECT uid, MAX(revision) AS max_revision
				FROM {$table}
				GROUP BY uid
			) ef_recents ON ef_recents.uid = ef.uid AND ef_recents.max_revision = ef.revision AND ef.is_deleted = 0
			ORDER BY ef.uid ASC
			LIMIT %d, %d
		";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $start, $limit ), ARRAY_A );

		return array_column( (array) $rows, 'json', 'uid' );
	}

	/**
	 * Returns published forms of the latest revision.
	 *
	 * @since 1.1.0
	 *
	 * @param int $start Offset to start from.
	 * @param int $limit Number of forms to return.
	 *
	 * @return Epicformbuilder_Models_Forms[] Array of forms.
	 * @throws Exception In case of data for created and updates timestamps could not be converted into DateTime objects.
	 */
	public function published( int $start = 0, int $limit = 5 ): array {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql   = /** @lang MySQL SQL */ "
			SELECT
				ef.uid,
				ef.revision,
				ef.json,
				ef.is_deleted,
				ef.created_utc,
				ef.updated_utc
			FROM {$table} ef
			INNER JOIN (
				SELECT uid, MAX(revision) AS max_revision
				FROM {$table}
				GROUP BY uid
			) ef_recents ON ef_recents.uid = ef.uid AND ef_recents.max_revision = ef.revision AND ef.is_deleted = 0
			ORDER BY ef.updated_utc DESC
			LIMIT %d, %d
		";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, $start, $limit );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $query, ARRAY_A );

		$form_factory = new Epicformbuilder_Factories_Form();
		$forms        = [];
		foreach ( $rows as $data ) {
			// One form that no longer hydrates (e.g. a field left with props its
			// model doesn't know) must not take the whole list down: the block and
			// widget form pickers would fail for every form.
			try {
				$forms[ $data['uid'] ] = $form_factory->form(
					$data['uid'],
					(int) $data['revision'],
					$data['json'],
					intval( $data['is_deleted'] ),
					$data['created_utc'],
					$data['updated_utc']
				);
			} catch ( Throwable $e ) {
				Epicformbuilder_Services_Logger::log(
					sprintf( 'Published form %1$s skipped, it could not be read: %2$s', $data['uid'], $e->getMessage() ),
					Epicformbuilder_Services_Logger::LEVEL_ERROR
				);
			}
		}
		return $forms;
	}
}
