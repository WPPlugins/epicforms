<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Recurring upgrade chores, so migrations express them one way.
 *
 * These wrap the operations dbDelta cannot perform. dbDelta creates tables
 * and widens columns, but it will not drop a column, and it will not
 * redefine an existing same-named index — verified on 2026-08-17, when a
 * UNIQUE KEY silently kept its old column list through a dbDelta run.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations
 */
trait Epicformbuilder_Migrations_Chores {

	/**
	 * Issues a schema write and throws when the database refuses it.
	 *
	 * Every write below goes through here, because wpdb::query() reports a
	 * failure by *returning false* and never throws — so a helper that
	 * discards the return value converts a failed ALTER TABLE into a silent
	 * no-op. The runner catches Throwable, records nothing on a throw, and
	 * retries next run; with a swallowed error there is nothing to catch, so
	 * the migration falls straight through to Ledger::record() and is marked
	 * applied forever. The concrete case that motivated this: drop_index()
	 * succeeds, add_index() fails (insufficient ALTER privilege on a managed
	 * host, a lock timeout, innodb_online_alter_log_max_size on a large
	 * table) and the table is left with no unique key at all while the
	 * ledger says the migration is done. That is exactly the permanent
	 * half-migrated state the ledger exists to make impossible.
	 *
	 * last_error is cleared first so a failure left over from an earlier,
	 * unrelated query cannot be misread as this one's, and it is consulted
	 * alongside the return value because the two are not redundant: a
	 * statement can report zero affected rows (a falsy-looking 0, which is
	 * success) and, on some wpdb error paths, return a non-false value with
	 * last_error set.
	 *
	 * @since 1.0.0
	 *
	 * @param string $sql       Complete statement; identifiers are already interpolated by the caller.
	 * @param string $operation Human-readable operation, used in the exception message.
	 * @param string $table     Fully prefixed table name, used in the exception message.
	 *
	 * @throws RuntimeException When the database rejects the statement.
	 *
	 * @return void
	 */
	private function chore_write( string $sql, string $operation, string $table ): void {
		global $wpdb;

		list( $result, $error ) = $this->with_lock_wait(
			static function () use ( $wpdb, $sql ) {
				$wpdb->last_error = '';

				// Identifiers cannot be bound and the caller has already assembled
				// them from plugin-authored constants, never from request input.
				$result = $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

				return [ $result, (string) $wpdb->last_error ];
			}
		);

		if ( false !== $result && '' === $error ) {
			return;
		}

		// Not escaped, unlike the esc_html()'d exception messages elsewhere in
		// this plugin: this message is caught by the runner and stored raw,
		// and its single point of output — the admin notice in epicforms.php
		// — already escapes it there. Escaping here as well would double-encode
		// the driver's own error text, so an apostrophe in a message like
		// "Can't DROP INDEX ..." would reach the admin as "Can&#039;t".
		$message = sprintf(
			'EpicForms migration chore failed: %1$s on `%2$s` — %3$s',
			$operation,
			$table,
			'' !== $error ? $error : 'the database rejected the statement without reporting an error'
		);

		throw new RuntimeException( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}

	/**
	 * Runs schema work with a short wait for the table's metadata lock, and
	 * returns what the work returns.
	 *
	 * Every ALTER TABLE first takes an exclusive metadata lock on its table.
	 * Behind an open transaction on that table (a backup, a stuck request) it
	 * waits up to the session's lock_wait_timeout, a year by default on MySQL
	 * and a day on MariaDB, and every later read and write of the table queues
	 * behind it, so the site stalls. With a short wait the statement fails
	 * with "Lock wait timeout exceeded" instead: the caller throws, nothing is
	 * recorded, and the runner retries on a later run. The wait bounds only
	 * the lock, not the statement's own work.
	 *
	 * The session's own value is read first and put back afterwards, also
	 * when the work throws. MySQL and MariaDB both have the variable.
	 *
	 * @since 1.6.0
	 *
	 * @param callable $work    The schema work.
	 * @param int      $seconds How long to wait for the lock, at least 1.
	 *
	 * @return mixed
	 */
	private function with_lock_wait( callable $work, int $seconds = 5 ) {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A session variable, not data.
		$previous = $wpdb->get_var( 'SELECT @@SESSION.lock_wait_timeout' );
		$set      = is_numeric( $previous );

		if ( $set ) {
			$wpdb->query( $wpdb->prepare( 'SET SESSION lock_wait_timeout = %d', max( 1, $seconds ) ) );
		}

		try {
			return $work();
		} finally {
			if ( $set ) {
				$wpdb->query( $wpdb->prepare( 'SET SESSION lock_wait_timeout = %d', (int) $previous ) );
			}
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Reports whether a named index exists on a table.
	 *
	 * Uses SHOW INDEX rather than information_schema.STATISTICS: MariaDB
	 * and MySQL both exclude TEMPORARY tables from information_schema, and
	 * the core PHPUnit harness silently rewrites every CREATE TABLE the
	 * test suite issues into CREATE TEMPORARY TABLE for isolation, which
	 * made every guard here permanently blind under test — verified with
	 * `SHOW COLUMNS` returning rows and information_schema returning none
	 * for the same temporary table in the same session. SHOW INDEX reads
	 * the session's view of the table either way.
	 *
	 * @since 1.0.0
	 *
	 * @param string $table Fully prefixed table name.
	 * @param string $index Index name.
	 *
	 * @return bool
	 */
	public function index_exists( string $table, string $index ): bool {
		global $wpdb;

		// Table name cannot be bound; it is a plugin-authored constant,
		// never request input. Backticked to survive reserved words.
		$found = $wpdb->get_results(
			$wpdb->prepare( "SHOW INDEX FROM `{$table}` WHERE Key_name = %s", $index ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		return ! empty( $found );
	}

	/**
	 * Reports whether a column exists on a table.
	 *
	 * SHOW COLUMNS rather than information_schema.COLUMNS — see index_exists().
	 *
	 * @since 1.0.0
	 *
	 * @param string $table  Fully prefixed table name.
	 * @param string $column Column name.
	 *
	 * @return bool
	 */
	public function column_exists( string $table, string $column ): bool {
		global $wpdb;

		// Table name cannot be bound; it is a plugin-authored constant,
		// never request input. Backticked to survive reserved words.
		$found = $wpdb->get_results(
			$wpdb->prepare( "SHOW COLUMNS FROM `{$table}` LIKE %s", $column ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		return ! empty( $found );
	}

	/**
	 * Drops an index when present.
	 *
	 * @since 1.0.0
	 *
	 * @param string $table Fully prefixed table name.
	 * @param string $index Index name.
	 *
	 * @throws RuntimeException When the index exists but cannot be dropped.
	 *
	 * @return void
	 */
	public function drop_index( string $table, string $index ): void {
		if ( ! $this->index_exists( $table, $index ) ) {
			return;
		}

		// Identifiers cannot be bound; both are plugin-authored constants,
		// never request input. Backticked to survive reserved words.
		$this->chore_write( "ALTER TABLE `{$table}` DROP INDEX `{$index}`", "DROP INDEX `{$index}`", $table );
	}

	/**
	 * Creates an index when absent.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $table   Fully prefixed table name.
	 * @param string   $index   Index name.
	 * @param string[] $columns Column names, in index order.
	 * @param bool     $unique  Whether the index is UNIQUE.
	 *
	 * @throws RuntimeException When the index is absent but cannot be created.
	 *
	 * @return void
	 */
	public function add_index( string $table, string $index, array $columns, bool $unique = false ): void {
		if ( $this->index_exists( $table, $index ) ) {
			return;
		}

		$list = '`' . implode( '`,`', $columns ) . '`';
		$kind = $unique ? 'UNIQUE INDEX' : 'INDEX';

		$this->chore_write(
			"ALTER TABLE `{$table}` ADD {$kind} `{$index}` ({$list})",
			"ADD {$kind} `{$index}` ({$list})",
			$table
		);
	}

	/**
	 * Adds a column when absent.
	 *
	 * @since 1.0.0
	 *
	 * @param string $table      Fully prefixed table name.
	 * @param string $column     Column name.
	 * @param string $definition SQL type and constraints.
	 *
	 * @throws RuntimeException When the column is absent but cannot be added.
	 *
	 * @return void
	 */
	public function add_column( string $table, string $column, string $definition ): void {
		if ( $this->column_exists( $table, $column ) ) {
			return;
		}

		$this->chore_write(
			"ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}",
			"ADD COLUMN `{$column}`",
			$table
		);
	}

	/**
	 * Drops a column when present. dbDelta never does this.
	 *
	 * @since 1.0.0
	 *
	 * @param string $table  Fully prefixed table name.
	 * @param string $column Column name.
	 *
	 * @throws RuntimeException When the column exists but cannot be dropped.
	 *
	 * @return void
	 */
	public function drop_column( string $table, string $column ): void {
		if ( ! $this->column_exists( $table, $column ) ) {
			return;
		}

		$this->chore_write(
			"ALTER TABLE `{$table}` DROP COLUMN `{$column}`",
			"DROP COLUMN `{$column}`",
			$table
		);
	}

	/**
	 * Creates a directory, optionally with an index.html placeholder.
	 *
	 * Uses index.html rather than an Options -Indexes .htaccess: a directive
	 * the server disallows turns the whole subtree into a 500, while a
	 * stray index file is inert.
	 *
	 * @since 1.0.0
	 *
	 * @param string $path       Absolute directory path.
	 * @param bool   $with_index Whether to drop an empty index.html in it.
	 *
	 * @throws RuntimeException When the directory cannot be created.
	 *
	 * @return void
	 */
	public function ensure_dir( string $path, bool $with_index = true ): void {
		if ( ! is_dir( $path ) ) {
			wp_mkdir_p( $path );
		}

		// Same reasoning as chore_write(): wp_mkdir_p() reports a failure by
		// returning false, and a migration whose directory was never created
		// must stay pending rather than be recorded as applied. The
		// index.html below is deliberately not asserted the same way — it is
		// belt-and-braces hardening of a directory that already exists, not
		// the thing the migration is for.
		if ( ! is_dir( $path ) ) {
			// Unescaped for the same reason as chore_write(); see there.
			$message = sprintf( 'EpicForms migration chore failed: could not create the directory `%s`', $path );

			throw new RuntimeException( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		if ( ! $with_index ) {
			return;
		}

		$index = rtrim( $path, '/\\' ) . '/index.html';

		if ( ! file_exists( $index ) ) {
			file_put_contents( $index, '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}

	/**
	 * Moves an option's value to a new key and removes the old one.
	 *
	 * Deliberately does NOT assert update_option()'s return value, unlike the
	 * schema chores above: update_option() returns false both when the write
	 * failed and when the stored value already equals the new one, and the
	 * second case is exactly what a correctly idempotent re-run looks like.
	 * Throwing on it would make every second call to this helper fail.
	 *
	 * @since 1.0.0
	 *
	 * @param string $from Current option name.
	 * @param string $to   New option name.
	 *
	 * @return void
	 */
	public function rename_option( string $from, string $to ): void {
		$value = get_option( $from, null );

		if ( null === $value ) {
			return;
		}

		update_option( $to, $value );
		delete_option( $from );
	}

	/**
	 * Clears every scheduled occurrence of a cron hook.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook Cron hook name.
	 *
	 * @return void
	 */
	public function unschedule_event( string $hook ): void {
		wp_clear_scheduled_hook( $hook );
	}

	/**
	 * The column's declared type, or '' when the column does not exist.
	 *
	 * Exposed so a migration can decide for itself whether a widening is
	 * still needed. modify_column() rewrites the whole table, so calling it
	 * unconditionally on every run would be an expensive no-op rather than a
	 * cheap one.
	 *
	 * Reads SHOW COLUMNS rather than information_schema — see index_exists()
	 * for why.
	 *
	 * @since 1.0.0
	 *
	 * @param string $table  Fully prefixed table name.
	 * @param string $column Column name.
	 *
	 * @return string e.g. 'varchar(191)', 'text'. Lowercased by MySQL itself.
	 */
	public function column_type( string $table, string $column ): string {
		global $wpdb;

		// Table name cannot be bound; it is a plugin-authored constant.
		$found = $wpdb->get_results(
			$wpdb->prepare( "SHOW COLUMNS FROM `{$table}` LIKE %s", $column ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		if ( empty( $found ) ) {
			return '';
		}

		return (string) $found[0]->Type;
	}

	/**
	 * Changes a column's type in place.
	 *
	 * Deliberately unguarded: only the caller knows which current types are
	 * acceptable, so the caller checks column_type() first. Guarding here on
	 * a string comparison against $definition would be fragile, because MySQL
	 * normalises what it reports back — the display width it adds to integer
	 * types is exactly what made dbDelta reissue ALTER TABLE forever on this
	 * plugin's ledger.
	 *
	 * Throws when the database refuses the statement, so a migration whose
	 * schema change failed is never recorded as applied.
	 *
	 * @since 1.0.0
	 *
	 * @param string $table      Fully prefixed table name.
	 * @param string $column     Column name.
	 * @param string $definition New SQL type and constraints.
	 *
	 * @return void
	 */
	public function modify_column( string $table, string $column, string $definition ): void {
		$this->chore_write(
			"ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` {$definition}",
			"MODIFY COLUMN `{$column}`",
			$table
		);
	}
}
