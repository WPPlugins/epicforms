<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the owner column and its keys to every Epic Forms table, and creates
 * the owner settings table.
 *
 * Every table but the migrations ledger gains
 * `owner varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT ''`
 * as its last column, so existing rows belong to owner '' and MySQL and
 * MariaDB can add it without rebuilding the table (`ALGORITHM=INSTANT`).
 * The cross-form lists then get the keys they need: the submissions inbox and
 * spam folder, the published forms, the drafts list and the recent
 * statistics. The old `spam_utc` key stays.
 *
 * The submissions table can hold millions of rows, so the work is batched,
 * one table per step. Each statement tries the online algorithms first,
 * which keep writes going, and falls back to a plain `ALTER TABLE` only when
 * the database refuses them; that fallback may copy the table and hold up
 * writes while it runs. Each statement waits at most a few seconds for its
 * table's metadata lock and then gives up, failing the step, so it never
 * queues the site's queries behind a long transaction. A table is marked ready
 * (Epicformbuilder_Db::mark_owner_ready()) as soon as it has its column and
 * keys, so queries scope by owner table by table. The submissions table,
 * the biggest, goes last.
 *
 * The cursor is the index of the next table, in an option that is deleted
 * when the migration is done. Every step checks what exists first, so a
 * step that is interrupted and repeated does no harm.
 *
 * Fresh installs get the same shape from the activator.
 *
 * @since 1.6.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations/versions
 */
class Epicformbuilder_Migrations_20261201090000_Add_Owner_Columns implements Epicformbuilder_Migration_Batched {

	use Epicformbuilder_Migrations_Chores;

	/**
	 * The option holding the index of the next table to migrate.
	 */
	public const CURSOR_OPTION = 'epicforms_owner_migration_cursor';

	/**
	 * The column, as the activator declares it.
	 *
	 * It is utf8mb4, not ascii: wpdb reads a table that mixes ascii and
	 * utf8mb4 columns as ascii-only and refuses every raw query on it that
	 * carries a non-ASCII value (a form answer, an email failure reason).
	 * The _bin collation keeps owners case-sensitive and exact; the format
	 * check keeps them ASCII.
	 */
	private const COLUMN = "owner varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT ''";

	/**
	 * Each table's keys: key => columns. The tables are in migration order.
	 */
	private const TABLES = [
		Epicformbuilder_Tables::OWNER_SETTINGS => [],
		Epicformbuilder_Tables::ACTION_LOG     => [],
		Epicformbuilder_Tables::EXPORTS        => [],
		Epicformbuilder_Tables::PENDING_VALUES => [],
		Epicformbuilder_Tables::STATISTICS     => [
			'owner_created' => 'owner,created_utc',
		],
		Epicformbuilder_Tables::FORM_DRAFTS    => [
			'owner_updated' => 'owner,is_deleted,updated_utc',
		],
		Epicformbuilder_Tables::FORMS          => [
			'owner_uid' => 'owner,uid,revision',
		],
		Epicformbuilder_Tables::SUBMISSIONS    => [
			'owner_created' => 'owner,created_utc',
			'owner_spam'    => 'owner,spam_utc',
		],
	];

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.6.0
	 *
	 * @return string
	 */
	public function id(): string {
		return '20261201090000_add_owner_columns';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.6.0
	 *
	 * @return string
	 */
	public function description(): string {
		return 'Add the owner column and its keys to every table';
	}

	/**
	 * Runs every remaining step. The runner calls step() instead; this is
	 * for a caller that has no time budget to respect.
	 *
	 * @since 1.6.0
	 *
	 * @throws RuntimeException When a table cannot be changed.
	 *
	 * @return void
	 */
	public function up(): void {
		while ( $this->step() ) {
			continue;
		}
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.6.0
	 *
	 * @throws RuntimeException When the table cannot be changed; the cursor
	 *                          stays on it, so the next run retries it.
	 *
	 * @return bool
	 */
	public function step(): bool {
		$tables = array_keys( self::TABLES );
		$cursor = max( 0, (int) get_option( self::CURSOR_OPTION, 0 ) );

		if ( isset( $tables[ $cursor ] ) ) {
			$this->migrate_table( $tables[ $cursor ], self::TABLES[ $tables[ $cursor ] ] );
		}

		++$cursor;

		if ( $cursor >= count( $tables ) ) {
			delete_option( self::CURSOR_OPTION );

			return false;
		}

		update_option( self::CURSOR_OPTION, $cursor, false );

		return true;
	}

	/**
	 * Gives one table its column and keys, then marks it ready.
	 *
	 * @param string                $table Unprefixed table name.
	 * @param array<string, string> $keys  Key name => column list.
	 *
	 * @throws RuntimeException When the table cannot be changed.
	 *
	 * @return void
	 */
	private function migrate_table( string $table, array $keys ): void {
		global $wpdb;

		$name = $wpdb->prefix . $table;

		if ( Epicformbuilder_Tables::OWNER_SETTINGS === $table ) {
			$this->create_settings_table( $name );
		}

		if ( ! $this->column_exists( $name, 'owner' ) ) {
			$this->alter( $name, 'ADD COLUMN ' . self::COLUMN, 'INSTANT' );
		}

		$missing = [];
		foreach ( $keys as $key => $columns ) {
			if ( ! $this->index_exists( $name, $key ) ) {
				$missing[] = "ADD INDEX `{$key}` ({$columns})";
			}
		}

		if ( $missing ) {
			// One statement builds every key of the table in one pass.
			$this->alter( $name, implode( ', ', $missing ), 'INPLACE' );
		}

		Epicformbuilder_Db::mark_owner_ready( $table );
	}

	/**
	 * Creates the owner settings table; a second run leaves it alone.
	 *
	 * @param string $name Prefixed table name.
	 *
	 * @throws RuntimeException When the table cannot be created.
	 *
	 * @return void
	 */
	private function create_settings_table( string $name ): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$this->chore_write(
			"CREATE TABLE IF NOT EXISTS `{$name}` (
				" . self::COLUMN . ",
				name varchar(191) NOT NULL DEFAULT '',
				value longtext NOT NULL,
				PRIMARY KEY (owner,name)
			) ENGINE=InnoDB {$charset_collate}",
			'create table',
			$name
		);
	}

	/**
	 * Runs an ALTER TABLE online: the first algorithm the database accepts,
	 * and a plain statement if it accepts none.
	 *
	 * @param string $name      Prefixed table name.
	 * @param string $change    The change, such as `ADD COLUMN …`.
	 * @param string $preferred The algorithm to try first when the filter
	 *                          doesn't say otherwise: INSTANT or INPLACE.
	 *
	 * Each statement waits at most lock_wait() seconds for the table's
	 * metadata lock. One that gives up ends the attempts: the next would wait
	 * for the same lock.
	 *
	 * @throws RuntimeException When even the plain statement is refused, or a
	 *                          statement gave up waiting for its lock.
	 *
	 * @return void
	 */
	private function alter( string $name, string $change, string $preferred ): void {
		global $wpdb;

		/**
		 * Filters the algorithms the owner migration tries, in order, before
		 * it falls back to a plain ALTER TABLE.
		 *
		 * Only the tests change this: the defaults are INSTANT for the
		 * column and INPLACE for the keys, each followed by the plain
		 * statement. INPLACE comes with LOCK=NONE, so writes keep going.
		 *
		 * @since 1.6.0
		 *
		 * @param string[] $algorithms Algorithm names, such as INSTANT.
		 * @param string   $change     The change being made.
		 */
		$algorithms = apply_filters(
			'epicforms_owner_migration_algorithms',
			'INSTANT' === $preferred ? [ 'INSTANT', 'INPLACE' ] : [ 'INPLACE' ],
			$change
		);

		$attempts = [];
		foreach ( is_array( $algorithms ) ? $algorithms : [] as $algorithm ) {
			if ( is_string( $algorithm ) && 1 === preg_match( '/^[A-Z_]{1,16}$/', $algorithm ) ) {
				$attempts[] = ', ALGORITHM=' . $algorithm . ( 'INSTANT' === $algorithm ? '' : ', LOCK=NONE' );
			}
		}
		$attempts[] = '';

		$wait     = $this->lock_wait();
		$suppress = $wpdb->suppress_errors( true );
		$error    = '';
		$busy     = false;

		try {
			foreach ( $attempts as $clause ) {
				list( $result, $error ) = $this->with_lock_wait(
					static function () use ( $wpdb, $name, $change, $clause ) {
						$wpdb->last_error = '';

						// Identifiers cannot be bound; they are plugin constants.
						$result = $wpdb->query( "ALTER TABLE `{$name}` {$change}{$clause}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

						return [ $result, (string) $wpdb->last_error ];
					},
					$wait
				);

				if ( false !== $result && '' === $error ) {
					return;
				}

				// Another connection keeps the table busy. The next statement
				// would wait for the same lock, so the step stops here.
				if ( false !== stripos( $error, 'lock wait timeout' ) ) {
					$busy = true;
					break;
				}
			}
		} finally {
			$wpdb->suppress_errors( $suppress );
		}

		if ( '' === $error ) {
			$error = 'the database rejected the statement';
		} elseif ( $busy ) {
			$error .= ' (the table was busy; a later run retries it)';
		}

		// Unescaped, like the chores' messages: the one place that prints it escapes it.
		throw new RuntimeException( sprintf( 'EpicForms migration failed: %1$s on `%2$s` — %3$s', $change, $name, $error ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}

	/**
	 * How long each statement waits for its table's metadata lock.
	 *
	 * @return int Seconds, at least 1.
	 */
	private function lock_wait(): int {
		/**
		 * Filters how long, in seconds, each ALTER TABLE of the owner migration
		 * waits for its table's metadata lock before it gives up. A statement
		 * that gives up fails its step: nothing is marked ready, and a later
		 * run retries the table. While a statement waits, other queries on
		 * the table wait behind it, so keep this short.
		 *
		 * @since 1.6.0
		 *
		 * @param int $seconds Seconds. Default 5.
		 */
		$seconds = apply_filters( 'epicforms_owner_migration_lock_wait', 5 );

		return is_numeric( $seconds ) ? max( 1, min( 31536000, (int) $seconds ) ) : 5;
	}
}
