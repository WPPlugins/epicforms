<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A best-effort single-holder lock around the migration run.
 *
 * **What this is not.** An earlier version of this docblock claimed
 * add_option() "returns false when the option already exists, which is a
 * compare-and-set". That is wrong, and the comment was worse than no comment
 * because it discouraged anyone from re-examining it. Core's add_option()
 * tests for existence through the object cache (`notoptions`, then
 * get_option()) and then writes with `INSERT ... ON DUPLICATE KEY UPDATE` —
 * an upsert, which cannot report a conflict. So it is a check-then-act
 * routed through the very cache the old comment rejected transients for, not
 * an atomic test-and-set. Two processes whose add_option() calls interleave
 * between the check and the write can both be told they acquired the lock.
 *
 * **What it therefore honestly provides:** it collapses the ordinary case —
 * two admins loading wp-admin at the same moment, an admin page load racing
 * a cron resume — down to one runner, and it bounds the damage of a fatal
 * mid-run by expiring after STALE_AFTER. It does not provide mutual
 * exclusion under a true interleave, and correctness must not rest on it.
 *
 * **Why that is acceptable, and why this is not rebuilt on GET_LOCK().**
 * The lock is defence in depth, not the correctness boundary. Migrations are
 * required to be idempotent (see docs/migrations.md), and Ledger::record()
 * uses INSERT IGNORE against a unique key, so two runners applying the same
 * migration concurrently produce one ledger row and no duplicate work that
 * an idempotent up() would not already tolerate. Buying real mutual
 * exclusion with GET_LOCK() would tie the subsystem to a MySQL-specific,
 * connection-scoped primitive that behaves differently under persistent
 * connections and proxies, to protect a property nothing depends on.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations
 */
class Epicformbuilder_Migrations_Lock {

	/**
	 * Option holding the acquisition timestamp.
	 *
	 * @var string
	 */
	public const OPTION = 'epicforms_migrations_lock';

	/**
	 * Seconds after which a held lock is presumed abandoned.
	 *
	 * A fatal mid-run leaves the option behind with no one to delete it. The
	 * window is generous because a batched backfill legitimately takes time.
	 *
	 * @var int
	 */
	public const STALE_AFTER = 900;

	/**
	 * Takes the lock, or reports that someone else holds it.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True when this process now holds the lock.
	 */
	public static function acquire(): bool {
		global $wpdb;

		// autoload 'no': this option is read only during a migration run, and
		// autoloading it would put it in every request's option cache.
		if ( add_option( self::OPTION, time(), '', false ) ) {
			return true;
		}

		$held_since = (int) get_option( self::OPTION );

		if ( 0 < $held_since && ( time() - $held_since ) < self::STALE_AFTER ) {
			return false;
		}

		if ( 0 >= $held_since ) {
			// The holder released it between our add_option() and this read,
			// so there is nothing to force-release and no timestamp to
			// compare against. Back off rather than guess: this is a lost
			// race, not an abandoned lock, and the next trigger acquires
			// cleanly.
			return false;
		}

		// Abandoned by a fatal mid-run. Force-release it, but as a
		// compare-and-DELETE rather than a plain delete_option(): the read
		// above and this write are not atomic, so two processes can both
		// observe the same stale timestamp. With an unconditional delete, A
		// deletes and re-adds (acquiring), then B deletes *A's fresh lock*
		// and re-adds — both believe they hold it, and A's release() then
		// deletes B's. Naming the exact value we read makes the second
		// delete affect zero rows, so only the process that actually cleared
		// the stale row goes on to re-add. This one DELETE is genuinely
		// atomic, which is more than add_option() offers, but it only makes
		// the stale path safe; see the class docblock for what the lock as a
		// whole does and does not guarantee.
		$sql = $wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
			self::OPTION,
			(string) $held_since
		);

		$deleted = $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

		if ( 1 !== (int) $deleted ) {
			// Someone else cleared the stale row first and is presumably
			// re-adding it. Back off.
			return false;
		}

		// The row was removed behind the option API's back, so its caches
		// have to be corrected by hand — otherwise the add_option() below
		// reads a cached value, believes the option still exists and refuses.
		// Mirrors what delete_option() does on a successful delete.
		wp_cache_delete( self::OPTION, 'options' );

		$notoptions = wp_cache_get( 'notoptions', 'options' );

		if ( is_array( $notoptions ) ) {
			$notoptions[ self::OPTION ] = true;
			wp_cache_set( 'notoptions', $notoptions, 'options' );
		}

		return (bool) add_option( self::OPTION, time(), '', false );
	}

	/**
	 * Releases the lock.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function release(): void {
		delete_option( self::OPTION );
	}
}
