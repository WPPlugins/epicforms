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

	/**
	 * Cached per-request result of {@see self::accepting_column_exists()}.
	 *
	 * @since 1.3.0
	 * @var bool|null
	 */
	private static ?bool $accepting_column_exists = null;

	private Epicformbuilder_Factories_Form $form_factory;

	public function __construct( Epicformbuilder_Factories_Form $form_factory ) {
		$this->form_factory = $form_factory;
	}

	/**
	 * @param string $uid
	 * @return Epicformbuilder_Models_Forms|Epicformbuilder_Models_Form_Draft|Epicformbuilder_Models_No_Form
	 * @throws Exception
	 */
	public function get( string $uid ): Epicformbuilder_Models_Forms {
		$sql = '
			SELECT
				uid,
				`json`,
				is_deleted,
				created_utc,
				updated_utc,
				(SELECT MAX(f.created_utc) FROM {epicforms_forms f} WHERE {owner f} AND f.uid = %s) AS published
			FROM {epicforms_form_drafts}
			WHERE
				{owner}
				AND uid = %s
			LIMIT 1
		';

		$data = Epicformbuilder_Db::get_row( $sql, [ $uid, $uid ] );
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
	 * @since 1.7.0 Takes `$search`.
	 *
	 * @param int    $start  Offset.
	 * @param int    $limit  Page size.
	 * @param string $search Only drafts whose title contains this text; '' for all.
	 * @return Epicformbuilder_Models_Forms[]|Epicformbuilder_Models_Form_Draft[]
	 * @throws Exception
	 */
	public function all( int $start = 0, int $limit = 5, string $search = '' ): array {
		global $wpdb;

		$filter = '';
		$args   = [];

		if ( '' !== $search ) {
			// LOWER() on both sides: MySQL's JSON_UNQUOTE() result compares case-sensitively.
			$filter = ' AND LOWER( JSON_UNQUOTE( JSON_EXTRACT( d.json, %s ) ) ) LIKE LOWER( %s )';
			$args[] = '$.title';
			$args[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		$args[] = $start;
		$args[] = $limit;

		$sql  = '
			SELECT
				d.uid,
				d.json,
				d.is_deleted,
				d.created_utc,
				d.updated_utc,
				(SELECT MAX(f.created_utc) FROM {epicforms_forms f} WHERE {owner f} AND f.uid = d.uid) AS published
			FROM {epicforms_form_drafts d}
			WHERE
				{owner d}
				AND d.is_deleted = 0' . $filter . '
			ORDER BY d.updated_utc DESC
			LIMIT %d, %d
		';
		$rows = Epicformbuilder_Db::get_results( $sql, $args );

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
		$sql = '
			INSERT INTO {epicforms_form_drafts}
			SET
				{owner_set}
				uid = %s,
				`json` = NULLIF(%s, %s),
				is_deleted = %d,
				created_utc = %s,
				updated_utc = %s
			ON DUPLICATE KEY UPDATE
				{set json},
				{set is_deleted},
				{set updated_utc}
		';
		// phpcs:ignore WordPress.PHP.DisallowShortTernary.Found
		$json = json_encode( $form->json, JSON_UNESCAPED_SLASHES ) ?: '';

		return (bool) Epicformbuilder_Db::query(
			$sql,
			[
				$form->uid,
				$json,
				'',
				$form->is_deleted,
				$form->created_utc->format( 'Y-m-d H:i:s' ),
				$form->updated_utc->format( 'Y-m-d H:i:s' ),
			]
		);
	}

	/**
	 * Mark Deleted = 1 all the drafts and all the forms based on this draft
	 *
	 * @param string $uid Form UID.
	 * @return bool False when the owner has no draft or published form of
	 *              that uid (nothing to delete), or when the update failed.
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public function delete( string $uid ): bool {
		// Nothing of this owner by that uid: no change, and no "deleted" to report.
		$held = null !== Epicformbuilder_Db::get_var( 'SELECT 1 FROM {epicforms_form_drafts} WHERE {owner} AND uid = %s LIMIT 1', [ $uid ] )
			|| null !== Epicformbuilder_Db::get_var( 'SELECT 1 FROM {epicforms_forms} WHERE {owner} AND uid = %s LIMIT 1', [ $uid ] );
		if ( ! $held ) {
			return false;
		}

		$updated_at = ( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) )->format( 'Y-m-d H:i:s' );
		$sql_draft  = '
			UPDATE {epicforms_form_drafts}
			SET
				is_deleted = %d,
				updated_utc = %s
			WHERE
				{owner}
				AND uid = %s
		';
		$sql_form   = '
			UPDATE {epicforms_forms}
			SET
				is_deleted = %d,
				updated_utc = %s
			WHERE
				{owner}
				AND uid = %s
		';

		try {
			Epicformbuilder_Db::transaction(
				static function () use ( $sql_draft, $sql_form, $updated_at, $uid ) {
					foreach ( [ $sql_draft, $sql_form ] as $sql ) {
						if ( false === Epicformbuilder_Db::query( $sql, [ 1, $updated_at, $uid ] ) ) {
							throw new RuntimeException( 'The update failed.' );
						}
					}
				}
			);
		} catch ( Epicformbuilder_Owner_Unknown $e ) {
			// An unknown owner is the REST layer's 403, not a failed update.
			throw $e;
		} catch ( RuntimeException $e ) {
			return false;
		}

		// Forms_Repository::get() caches by UID; without this a deleted
		// form stays publicly servable until that entry expires.
		wp_cache_delete( Epicformbuilder_Owner::key( $uid ), 'epicforms_forms' );

		return true;
	}

	/**
	 * Whether the drafts table has the accepting switch yet.
	 *
	 * Until the migration has run every form accepts entries.
	 *
	 * @since 1.3.0
	 *
	 * @return bool
	 */
	private static function accepting_column_exists(): bool {
		if ( null === self::$accepting_column_exists ) {
			global $wpdb;

			$table = $wpdb->prefix . self::$table;

			// Table name cannot be bound; it is a plugin-authored constant.
			$found = $wpdb->get_col(
				$wpdb->prepare( "SHOW COLUMNS FROM `{$table}` LIKE %s", 'accepting\\_entries' ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			);

			self::$accepting_column_exists = ! empty( $found );
		}

		return self::$accepting_column_exists;
	}

	/**
	 * Clears the cached accepting column check.
	 *
	 * Registered on `switch_blog`, and called by the migration that adds the
	 * column.
	 *
	 * @since 1.3.0
	 *
	 * @return void
	 */
	public static function reset_accepting_column_cache(): void {
		self::$accepting_column_exists = null;
	}

	/**
	 * Whether the owner has the form open to new entries.
	 *
	 * A form with no draft row, or a site that hasn't got the column yet,
	 * accepts entries.
	 *
	 * @since 1.3.0
	 *
	 * @param string $uid Form UID.
	 *
	 * @return bool
	 */
	public static function is_accepting( string $uid ): bool {
		if ( ! self::accepting_column_exists() ) {
			return true;
		}

		$value = Epicformbuilder_Db::get_var( 'SELECT accepting_entries FROM {epicforms_form_drafts} WHERE {owner} AND uid = %s', [ $uid ] );

		return null === $value || 0 !== (int) $value;
	}

	/**
	 * Turns a form's new entries on or off, leaving its schedule alone.
	 *
	 * Kept out of {@see self::upsert()} so saving the editor never changes it.
	 *
	 * @since 1.3.0
	 *
	 * @param string $uid Form UID.
	 * @param bool   $on  True to accept entries.
	 *
	 * @return bool True when the form has the switch set that way afterwards;
	 *              false when there is no such draft or the column is missing.
	 */
	public static function set_accepting( string $uid, bool $on ): bool {
		if ( ! self::accepting_column_exists() ) {
			return false;
		}

		$updated = Epicformbuilder_Db::query( 'UPDATE {epicforms_form_drafts} SET accepting_entries = %d WHERE {owner} AND uid = %s', [ $on ? 1 : 0, $uid ] );

		if ( false === $updated ) {
			return false;
		}

		if ( $updated > 0 ) {
			return true;
		}

		// Nothing changed: either the switch already held this value or there
		// is no such draft.
		$stored = Epicformbuilder_Db::get_var( 'SELECT accepting_entries FROM {epicforms_form_drafts} WHERE {owner} AND uid = %s', [ $uid ] );

		return null !== $stored && (bool) (int) $stored === $on;
	}
}
