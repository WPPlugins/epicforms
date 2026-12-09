<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies every migration this site has not already recorded.
 *
 * Ordering is by migration id across all contributing plugins, so a core
 * migration and an addon migration written on the same day interleave in
 * authoring order. This is deliberately not a dependency graph: a migration
 * that requires another asserts its own precondition and throws if unmet,
 * which leaves it pending and retries once the dependency lands.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations
 */
class Epicformbuilder_Migrations_Runner {

	/**
	 * Option holding the errors from the last run that failed.
	 *
	 * Autoload is 'no', same reasoning as the lock option: read only by the
	 * admin_notices callback and by wp-cli, never on a normal request.
	 *
	 * @var string
	 */
	public const FAILURES_OPTION = 'epicforms_migration_failures';

	/**
	 * Default seconds a single batched migration may spend per request before
	 * it must yield and resume on the next pass.
	 *
	 * Read through the `epicforms_migrations_time_budget` filter rather than
	 * used directly, so a bounded test can force an immediate deadline (e.g.
	 * return 0) instead of actually burning this many real seconds to prove
	 * the expiry path. That filter exists for test runs, not as a knob site
	 * owners are meant to tune.
	 *
	 * @var int
	 */
	public const TIME_BUDGET = 20;

	/**
	 * Collects every registered migration, in id order.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int, array<string, mixed>> Each ['plugin' => string, 'migration' => Epicformbuilder_Migration].
	 */
	public static function all(): array {
		/**
		 * Filters the migrations every plugin contributes.
		 *
		 * Keyed by plugin slug, valued by a list of Epicformbuilder_Migration
		 * objects. Addons hook this rather than owning any upgrade machinery
		 * of their own.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, Epicformbuilder_Migration[]> $migrations Registered migrations.
		 */
		$registered = (array) apply_filters( 'epicforms_migrations', [] );

		$flat = [];

		foreach ( $registered as $plugin => $migrations ) {
			foreach ( (array) $migrations as $migration ) {
				if ( ! $migration instanceof Epicformbuilder_Migration ) {
					continue;
				}

				$flat[] = [
					'plugin'    => (string) $plugin,
					'migration' => $migration,
				];
			}
		}

		usort(
			$flat,
			static function ( array $a, array $b ): int {
				return strcmp( $a['migration']->id(), $b['migration']->id() );
			}
		);

		return $flat;
	}

	/**
	 * The registered migrations this site has not recorded.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function pending(): array {
		Epicformbuilder_Migrations_Ledger::ensure_table();

		$applied = Epicformbuilder_Migrations_Ledger::applied();
		$pending = [];

		foreach ( self::all() as $entry ) {
			$done = isset( $applied[ $entry['plugin'] ] ) ? $applied[ $entry['plugin'] ] : [];

			if ( in_array( $entry['migration']->id(), $done, true ) ) {
				continue;
			}

			$pending[] = $entry;
		}

		return $pending;
	}

	/**
	 * Whether this request is entitled to apply a schema change.
	 *
	 * The guard lives here rather than on the hooks because the guarantee
	 * belongs with the thing being guarded: `run()` is reachable from three
	 * registered hooks, from wp-cli, and from any third-party call, and a
	 * property asserted per hook is only as good as the next hook someone
	 * adds. It was previously asserted by hook choice alone, and that was
	 * simply wrong — `admin_init` is NOT an authenticated hook. Verified at
	 * source in this WordPress install:
	 *
	 * - `wp-admin/admin-ajax.php` fires `admin_init` at line 45 and only
	 *   reaches `is_user_logged_in()` at line 178, 133 lines later.
	 * - `wp-admin/admin-post.php` fires `admin_init` at line 27 and checks
	 *   `is_user_logged_in()` at line 36.
	 *
	 * So a logged-out request to either endpoint ran the migration runner.
	 * `upgrader_process_complete` is likewise reachable from WP-Cron, via
	 * `wp_version_check()` -> `wp_maybe_auto_update()` when `$doing_cron`,
	 * and default WP-Cron is spawned by anonymous front-end visits.
	 *
	 * The predicate, and why each clause is what it is:
	 *
	 * - **WP-CLI** always passes. `wp epicforms migrate` is the deploy path;
	 *   it has no current user by design and shell access already outranks
	 *   any capability check.
	 * - **The resume action** always passes. A batched migration that
	 *   exhausts its time budget schedules `epicforms_migrations_resume`,
	 *   and default WP-Cron fires it from whichever request is due — often
	 *   an anonymous front-end visit. That is spec 3.8's deliberate bounded
	 *   exception: `step()` is time-budgeted and interruptible, so the worst
	 *   case is one visitor's request spending the budget on background
	 *   work. Scoped with `doing_action()` rather than `wp_doing_cron()` so
	 *   it stays an exception for that one hook instead of a general "cron
	 *   may migrate" bypass.
	 * - **Ajax never passes**, authenticated or not. This is what closes the
	 *   `admin-ajax.php` hole: the auth check there runs long after
	 *   `admin_init`, so the capability test below cannot be trusted at that
	 *   point in the request. An ajax handler is also the wrong place to pay
	 *   for an `ALTER TABLE` — the next ordinary admin page load runs it.
	 * - **Otherwise a logged-in site administrator is required.**
	 *   `manage_options` rather than `activate_plugins`: the ledger is
	 *   per-site (`$wpdb->prefix`) and spec 7.5 has each site in a network
	 *   migrate independently on its own `admin_init`, but `map_meta_cap()`
	 *   denies `activate_plugins` to a multisite site administrator unless
	 *   the network owner has delegated the plugins menu — which is not the
	 *   default. Requiring it would leave most multisite sub-sites
	 *   permanently un-migrated. `manage_options` is administrator-only on
	 *   both single site and multisite, and is the same capability the
	 *   failure notice uses, so one role sees the problem and can fix it.
	 *
	 * `is_user_logged_in()` is redundant next to `current_user_can()` (user 0
	 * holds no capabilities) and is kept for the reader: the property being
	 * asserted is "a real administrator asked for this", not "some filter
	 * granted a capability".
	 *
	 * @since 1.0.0
	 *
	 * @return bool True when this request may apply migrations.
	 */
	private static function may_run(): bool {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return true;
		}

		if ( doing_action( 'epicforms_migrations_resume' ) ) {
			return true;
		}

		if ( wp_doing_ajax() ) {
			return false;
		}

		return is_user_logged_in() && current_user_can( 'manage_options' );
	}

	/**
	 * Applies pending migrations.
	 *
	 * Refuses outright on any request that is not a genuine administrative
	 * one — see may_run(), which is the actual guarantee that a public
	 * request never pays for a schema change.
	 *
	 * Pending work is computed once, before the lock is taken, so a healthy
	 * site with nothing to do never pays for a lock add_option()/
	 * delete_option() pair. This does leave a race: two processes can both
	 * compute the same non-empty pending list before either acquires the
	 * lock, but only one of them actually gets it — the loser's stale list
	 * is never acted on, since it falls straight into the skip branch below
	 * rather than the loop. Deliberately not re-read inside the lock: the
	 * extra query that belt-and-braces would cost runs on every single
	 * call, to guard a window that only matters on the rare concurrent
	 * request, and the skip path already makes the loser's work a no-op.
	 *
	 * @since 1.0.0
	 *
	 * @return Epicformbuilder_Migrations_Result
	 */
	public static function run(): Epicformbuilder_Migrations_Result {
		$result = new Epicformbuilder_Migrations_Result();

		if ( ! self::may_run() ) {
			return $result;
		}

		$pending = self::pending();

		if ( empty( $pending ) ) {
			// Clear a stale failure here too, not only on the success path
			// below. Otherwise an addon migration fails, the admin responds
			// by deactivating that addon, the migration stops being
			// registered — and every wp-admin page then shows a permanent,
			// undismissable error about a plugin that is no longer
			// installed, with no run that can ever clear it.
			//
			// Read-before-delete because delete_option() issues a SELECT
			// whether or not the option exists, and this path runs on every
			// admin page load of a healthy site. The read is not an extra
			// query: the admin_notices callback reads the same option later
			// in the request, so this only moves that read earlier and warms
			// the notoptions cache for it.
			if ( false !== get_option( self::FAILURES_OPTION ) ) {
				delete_option( self::FAILURES_OPTION );
			}

			return $result;
		}

		if ( ! Epicformbuilder_Migrations_Lock::acquire() ) {
			$result->skipped = count( $pending );

			return $result;
		}

		try {
			foreach ( $pending as $entry ) {
				$plugin    = $entry['plugin'];
				$migration = $entry['migration'];
				$started   = microtime( true );

				try {
					if ( $migration instanceof Epicformbuilder_Migration_Batched ) {
						/**
						 * Filters the per-migration time budget, in seconds.
						 *
						 * Exists so a bounded test run can force an immediate
						 * deadline (return 0) rather than actually waiting out
						 * TIME_BUDGET real seconds to exercise the expiry path.
						 * Not intended as a site-owner tuning knob.
						 *
						 * @since 1.0.0
						 *
						 * @param float $budget Seconds a batched migration may run before yielding.
						 */
						$budget   = (float) apply_filters( 'epicforms_migrations_time_budget', self::TIME_BUDGET );
						$deadline = microtime( true ) + $budget;

						// Across owners: a migration changes the whole install, and
						// cron or wp-cli can't tell an owner.
						while ( Epicformbuilder_Owner::across_owners( [ $migration, 'step' ] ) ) {
							if ( microtime( true ) >= $deadline ) {
								// Out of budget: record nothing, resume later.
								// The migration owns its own cursor, so the
								// next pass picks up where this one stopped.
								wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'epicforms_migrations_resume' );

								continue 2;
							}
						}
					} else {
						Epicformbuilder_Owner::across_owners( [ $migration, 'up' ] );
					}
				} catch ( Throwable $e ) {
					// One failure must not stop its neighbours, and nothing is
					// recorded, so this migration is pending again next run.
					++$result->failed;
					$result->errors[] = [
						'plugin'  => $plugin,
						'id'      => $migration->id(),
						'message' => $e->getMessage(),
					];

					continue;
				}

				Epicformbuilder_Migrations_Ledger::record(
					$plugin,
					$migration->id(),
					(int) round( ( microtime( true ) - $started ) * 1000 )
				);

				++$result->applied;
			}
		} finally {
			Epicformbuilder_Migrations_Lock::release();
		}

		// Persisted rather than returned-only, so a failure survives past
		// this request: the admin_notices callback below is a pure reader of
		// this option, and a wp-cli run's failure becomes visible in
		// wp-admin without wp-admin ever re-attempting the migration itself.
		// A later successful run clears it, so the notice is self-healing.
		if ( empty( $result->errors ) ) {
			delete_option( self::FAILURES_OPTION );
		} else {
			update_option( self::FAILURES_OPTION, $result->errors, false );
		}

		return $result;
	}

	/**
	 * Marks every registered migration applied without running any of it.
	 *
	 * The fresh-install baseline. The activator has just created the current
	 * schema, so replaying the history that produced it would at best be
	 * wasted work and at worst destructive.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function stamp_all(): void {
		Epicformbuilder_Migrations_Ledger::ensure_table();

		foreach ( self::all() as $entry ) {
			Epicformbuilder_Migrations_Ledger::record( $entry['plugin'], $entry['migration']->id(), 0 );
		}
	}
}
