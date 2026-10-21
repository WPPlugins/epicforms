<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-repository.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';

class Epicformbuilder_Repositories_Form_Drafts implements Epicformbuilder_Repository {

	/** @var int default MySQL query limit */
	public const DEFAULT_LIMIT = 5;

	/**
	 * Database table name.
	 *
	 * @var string
	 */
	public static string $table = 'epicforms_form_drafts';

	private Epicformbuilder_Factories_Form $form_factory;

	public function __construct( Epicformbuilder_Factories_Form $form_factory ) {
		$this->form_factory = $form_factory;
	}

	/**
	 * @TODO: protect form draft fetch with adding owner id into SQL where statement
	 * @param string $uid
	 * @return Epicformbuilder_Models_Forms|Epicformbuilder_Models_Form_Draft|Epicformbuilder_Models_No_Form
	 * @throws Exception
	 */
	public function get( string $uid ): Epicformbuilder_Models_Forms {
		global $wpdb;

		$table       = $wpdb->prefix . self::$table;
		$forms_table = $wpdb->prefix . Epicformbuilder_Repositories_Forms::$table;
		$sql         = "
			SELECT
				uid,
				`json`,
				is_deleted,
				created_utc,
				updated_utc,
				(SELECT MAX(created_utc) FROM {$forms_table} WHERE uid=%s) AS published
			FROM {$table}
			WHERE
				uid = %s
			LIMIT 1
		";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$data = $wpdb->get_row( $wpdb->prepare( $sql, $uid, $uid ), ARRAY_A );
		if ( null === $data ) {
			$form = new Epicformbuilder_Models_No_Form( $uid );
		} else {
			$published = $data['published']
				? DateTime::createFromFormat( 'Y-m-d H:i:s', $data['published'] )
				: null;

			$form = $this->form_factory->draft(
				$data['uid'],
				$data['json'],
				intval( $data['is_deleted'] ),
				$data['created_utc'],
				$data['updated_utc'],
				$published
			);
		}

		return $form;
	}

	/**
	 * Get user's draft forms of the recent versions
	 *
	 * @param int $start
	 * @param int $limit
	 * @return Epicformbuilder_Models_Forms[]|Epicformbuilder_Models_Form_Draft[]
	 * @throws Exception
	 */
	public function all( int $start = 0, int $limit = 5 ): array {
		global $wpdb;

		$table_drafts = $wpdb->prefix . self::$table;
		$table_forms  = $wpdb->prefix . Epicformbuilder_Repositories_Forms::$table;
		$sql          = /** @lang MySQL SQL */ "
			SELECT
				d.uid,
				d.json,
				d.is_deleted,
				d.created_utc,
				d.updated_utc,
				(SELECT MAX(f.created_utc) FROM {$table_forms} AS f WHERE f.uid = d.uid) AS published
			FROM {$table_drafts} AS d
			WHERE
				d.is_deleted = 0
			ORDER BY d.updated_utc DESC
			LIMIT %d, %d
		";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, $start, $limit );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $query, ARRAY_A );

		$form_factory = new Epicformbuilder_Factories_Form();
		$forms        = [];
		foreach ( $rows as $data ) {
			$published = $data['published']
				? DateTime::createFromFormat( 'Y-m-d H:i:s', $data['published'] )
				: null;

			$forms[ $data['uid'] ] = $form_factory->draft(
				$data['uid'],
				$data['json'],
				intval( $data['is_deleted'] ),
				$data['created_utc'],
				$data['updated_utc'],
				$published
			);
		}
		return $forms;
	}

	public function upsert( Epicformbuilder_Models_Forms $form ): bool {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;
		$sql   = /** @lang MySQL SQL */ "
			INSERT INTO {$table}
			SET
				uid = %s,
				`json` = NULLIF(%s, ''),
				is_deleted = %d,
				created_utc = %s,
				updated_utc = %s
			ON DUPLICATE KEY UPDATE
				`json` = NULLIF(%s, ''),
				is_deleted = %d,
				updated_utc = %s
		";
		// phpcs:ignore WordPress.PHP.DisallowShortTernary.Found
		$json = json_encode( $form->json, JSON_UNESCAPED_SLASHES ) ?: '';
		$sql  = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql,
			$form->uid,
			$json,
			$form->is_deleted,
			$form->created_utc->format( 'Y-m-d H:i:s' ),
			$form->updated_utc->format( 'Y-m-d H:i:s' ),
			$json,
			$form->is_deleted,
			$form->updated_utc->format( 'Y-m-d H:i:s' )
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (bool) $wpdb->query( $sql );
	}

	/**
	 * Mark Deleted = 1 all the drafts and all the forms based on this draft
	 *
	 * @param string $uid
	 * @return bool
	 * @throws Exception
	 */
	public function delete( string $uid ): bool {
		global $wpdb;

		$updated_at     = ( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) )->format( 'Y-m-d H:i:s' );
		$table          = $wpdb->prefix . static::$table;
		$sql_draft_form = /** @lang MySQL SQL */ "
			UPDATE {$table}
			SET
				is_deleted = %d,
				updated_utc = %s
			WHERE
				uid = %s
		";
		$sql_draft_form = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql_draft_form,
			1,
			$updated_at,
			$uid
		);

		$table    = $wpdb->prefix . Epicformbuilder_Repositories_Forms::$table;
		$sql_form = /** @lang MySQL SQL */ "
			UPDATE {$table}
			SET
				is_deleted = %d,
				updated_utc = %s
			WHERE
				uid = %s
		";
		$sql_form = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql_form,
			1,
			$updated_at,
			$uid
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( 'START TRANSACTION' );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$is_draft_updated = false !== $wpdb->query( $sql_draft_form );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$is_form_updated  = false !== $wpdb->query( $sql_form );
		$result           = $is_draft_updated && $is_form_updated;
		if ( $result ) {
			$wpdb->query( 'COMMIT' );
			// Forms_Repository::get() caches by UID; without this a deleted
			// form stays publicly servable until that entry expires.
			wp_cache_delete( $uid, 'epicforms_forms' );
		} else {
			$wpdb->query( 'ROLLBACK' );
		}
		return $result;
	}
}
