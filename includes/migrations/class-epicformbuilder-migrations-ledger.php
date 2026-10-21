<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Records which migrations have actually succeeded on this site.
 *
 * One row per (plugin, migration_id). This is the whole reason the runner can
 * retry a failure safely: a step that throws records nothing, so it is pending
 * again next run, and a fix shipped in a patch release actually applies. A
 * single "last version" option cannot express that, which is why the prior
 * upgrader had to choose between retrying everything forever and marking
 * everything done.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations
 */
class Epicformbuilder_Migrations_Ledger {

	/**
	 * Table prefixes whose ledger table ensure_table() has already asserted
	 * this request, as a `prefix => true` set.
	 *
	 * Request-scoped memoization only — deliberately never persisted, so a
	 * site whose table is genuinely missing still gets it created on the
	 * very next request. Without this, admin_init calling pending() (via
	 * Runner::run()) and then admin_notices calling pending() again (or
	 * wp-cli calling it once more) each pay for dbDelta's DESCRIBE/SHOW
	 * INDEX introspection, even though nothing changed since the first call.
	 *
	 * Keyed by `$wpdb->prefix` rather than a bare boolean, because the table
	 * this memo stands for is `$wpdb->prefix . Tables::MIGRATIONS` and
	 * switch_to_blog() rewrites that prefix mid-request. A single flag made
	 * the memo lie on multisite in two real paths: Activator::activate( true )
	 * loops every site in the network, so only the first one would get a
	 * ledger table (and therefore only the first one a stamp_all() baseline);
	 * and epicformbuilder_initialize_new_site() switches to a brand-new site
	 * during a request where the flag is already true, so that site would
	 * never get one at all.
	 *
	 * @var array<string, bool>
	 */
	private static $ensured = [];

	/**
	 * Creates the ledger table when absent.
	 *
	 * This is the one piece of schema that cannot itself be migrated, so it is
	 * asserted directly before any migration runs.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function ensure_table(): void {
		global $wpdb;

		if ( isset( self::$ensured[ $wpdb->prefix ] ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table           = $wpdb->prefix . Epicformbuilder_Tables::MIGRATIONS;
		$charset_collate = $wpdb->get_charset_collate();

		// duration_ms is declared with an explicit display width (int(10),
		// matching what DESCRIBE reports on MariaDB) so dbDelta's textual
		// diff sees no change on a repeat call. Without it, every call after
		// the first reissues "ALTER TABLE ... CHANGE COLUMN duration_ms"
		// even though nothing changed — harmless in isolation, but this
		// runs on every Runner::run()/pending() call, and ALTER TABLE
		// (unlike CREATE/DROP TEMPORARY TABLE) is not exempt from MySQL's
		// implicit-commit-on-DDL rule, so under WP_UnitTestCase it silently
		// collapses the test's SAVEPOINT and leaks state into later tests.
		dbDelta(
			"
			CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				plugin varchar(64) NOT NULL DEFAULT '',
				migration_id varchar(191) NOT NULL DEFAULT '',
				applied_utc datetime NOT NULL,
				duration_ms int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_migration (plugin,migration_id)
			) ENGINE=InnoDB {$charset_collate};
			"
		);

		self::$ensured[ $wpdb->prefix ] = true;
	}

	/**
	 * Every applied migration id, grouped by contributing plugin.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string[]>
	 */
	public static function applied(): array {
		global $wpdb;

		$table = $wpdb->prefix . Epicformbuilder_Tables::MIGRATIONS;

		// Table name cannot be bound; it is a plugin-authored constant, never request input.
		$rows = $wpdb->get_results( "SELECT plugin, migration_id FROM {$table} ORDER BY migration_id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$out = [];

		foreach ( (array) $rows as $row ) {
			$out[ $row['plugin'] ][] = $row['migration_id'];
		}

		return $out;
	}

	/**
	 * Reports whether one migration has already been applied.
	 *
	 * @since 1.0.0
	 *
	 * @param string $plugin Contributing plugin slug.
	 * @param string $id     Migration id.
	 *
	 * @return bool
	 */
	public static function has( string $plugin, string $id ): bool {
		global $wpdb;

		$table = $wpdb->prefix . Epicformbuilder_Tables::MIGRATIONS;

		$found = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT COUNT(*) FROM {$table} WHERE plugin = %s AND migration_id = %s",
				$plugin,
				$id
			)
		);

		return 0 < (int) $found;
	}

	/**
	 * Records a successful migration.
	 *
	 * INSERT IGNORE rather than a check-then-insert: two runners racing past
	 * the lock (a forced stale release) must not produce a duplicate row, and
	 * the unique key already expresses the constraint.
	 *
	 * @since 1.0.0
	 *
	 * @param string $plugin      Contributing plugin slug.
	 * @param string $id          Migration id.
	 * @param int    $duration_ms Wall-clock duration.
	 *
	 * @return void
	 */
	public static function record( string $plugin, string $id, int $duration_ms = 0 ): void {
		global $wpdb;

		$table = $wpdb->prefix . Epicformbuilder_Tables::MIGRATIONS;

		$wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"INSERT IGNORE INTO {$table} (plugin, migration_id, applied_utc, duration_ms) VALUES (%s, %s, %s, %d)",
				$plugin,
				$id,
				gmdate( 'Y-m-d H:i:s' ),
				$duration_ms
			)
		);
	}

	/**
	 * Drops every ledger row belonging to one plugin.
	 *
	 * For a plugin whose uninstall removes what its migrations created. The
	 * ledger is what stops a migration running twice, so leaving rows behind
	 * for a plugin that has just deleted its own tables means a reinstall
	 * finds every migration already marked applied and never recreates them —
	 * the plugin then boots against schema that is not there.
	 *
	 * Only the plugin that owns the rows should call this, and only when it
	 * is genuinely discarding its data. Deactivation must NOT call it:
	 * a deactivated plugin's schema is still on disk, and forgetting its
	 * history would replay every migration on reactivation.
	 *
	 * @since 1.0.0
	 *
	 * @param string $plugin Contributing plugin slug, as used in the filter.
	 *
	 * @return int Rows removed. Zero when the plugin had no history, or when
	 *             the ledger itself is already gone.
	 */
	public static function forget( string $plugin ): int {
		global $wpdb;

		$table = $wpdb->prefix . Epicformbuilder_Tables::MIGRATIONS;

		// The ledger may already have been dropped: an addon's uninstall can
		// run after core's, and core's takes the table with it. Nothing to
		// forget in that case, and no reason to raise a database error over
		// it. SHOW TABLES is sound here because the ledger is a real table
		// even under the test harness — tests/bootstrap.php activates before
		// WordPress installs its CREATE TEMPORARY TABLE rewrite.
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );

		if ( $table !== $exists ) {
			return 0;
		}

		$deleted = $wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"DELETE FROM `{$table}` WHERE plugin = %s",
				$plugin
			)
		);

		return false === $deleted ? 0 : (int) $deleted;
	}
}
