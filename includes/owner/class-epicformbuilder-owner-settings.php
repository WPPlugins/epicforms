<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings that belong to an owner (see `Epicformbuilder_Owner`).
 *
 * Owner '' keeps its settings in `wp_options` under the same names they
 * always had, so nothing moves on an ordinary site. Any other owner keeps
 * them in the `epicforms_owner_settings` table, through `Epicformbuilder_Db`.
 *
 * Values are written with `maybe_serialize()` and read with
 * `maybe_unserialize()`, so a value looks the same in both places.
 * `compare_and_swap()` and `delete_if()` compare the stored serialized text
 * byte for byte (not case-insensitively, as a plain `=` on text would), and
 * `add()`, `compare_and_swap()` and `delete_if()` are single SQL statements,
 * so they can build a lock.
 *
 * Other owners' reads are memoised for the request, per owner and name; every
 * write through this class forgets the entry, and
 * `Epicformbuilder_Owner::reset()` forgets them all. Code that coordinates
 * with other requests should use the atomic methods, not `get()`.
 *
 * Raw `$wpdb` statements on `wp_options` are allowed in this class only.
 *
 * @since 1.6.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/owner
 */
final class Epicformbuilder_Owner_Settings {

	/**
	 * Rows removed per statement by erase_owner().
	 */
	private const ERASE_BATCH = 1000;

	/**
	 * Request memo: owner => name => [ value ] (present) or false (absent).
	 *
	 * @var array<string, array<string, array|false>>
	 */
	private static $memo = [];

	/**
	 * Reads a setting of the current owner.
	 *
	 * @since 1.6.0
	 *
	 * @param string $name    The setting name.
	 * @param mixed  $default Returned when the setting doesn't exist.
	 *
	 * @return mixed
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function get( string $name, $default = false ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.defaultFound -- The contract's name; it is the same as get_option().
		$owner = Epicformbuilder_Owner::current();
		if ( '' === $owner ) {
			return get_option( $name, $default );
		}

		if ( ! array_key_exists( $name, self::$memo[ $owner ] ?? [] ) ) {
			$row                           = Epicformbuilder_Db::get_row( 'SELECT value FROM {epicforms_owner_settings} WHERE {owner} AND name = %s', [ $name ] );
			self::$memo[ $owner ][ $name ] = null === $row ? false : [ maybe_unserialize( $row['value'] ) ];
		}

		$found = self::$memo[ $owner ][ $name ];

		return false === $found ? $default : $found[0];
	}

	/**
	 * Adds a setting only if it doesn't exist. One atomic statement.
	 *
	 * @since 1.6.0
	 *
	 * @param string $name     The setting name.
	 * @param mixed  $value    The value.
	 * @param bool   $autoload Whether `wp_options` autoloads it (owner '' only).
	 *
	 * @return bool Whether this call created it.
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function add( string $name, $value, bool $autoload = false ): bool {
		global $wpdb;

		$owner = Epicformbuilder_Owner::current();
		$text  = maybe_serialize( $value );

		if ( '' === $owner ) {
			// add_option() is an upsert, so it can't tell who won a race.
			$rows = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, %s)", $name, $text, $autoload ? 'on' : 'off' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The one place that may write wp_options directly.
			self::forget_option( $name );

			return 1 === $rows;
		}

		self::forget( $owner, $name );

		return 1 === Epicformbuilder_Db::insert_ignore(
			Epicformbuilder_Tables::OWNER_SETTINGS,
			[
				'name'  => $name,
				'value' => $text,
			]
		);
	}

	/**
	 * Writes a setting, creating it if needed.
	 *
	 * @since 1.6.0
	 *
	 * @param string    $name     The setting name.
	 * @param mixed     $value    The value.
	 * @param bool|null $autoload Whether `wp_options` autoloads it; null leaves
	 *                            an existing option as it is. Owner '' only.
	 *
	 * @return bool True when the stored value changed (like update_option()):
	 *              false when it was already that value, or the write failed.
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function update( string $name, $value, ?bool $autoload = null ): bool {
		$owner = Epicformbuilder_Owner::current();
		if ( '' === $owner ) {
			return update_option( $name, $value, $autoload );
		}

		self::forget( $owner, $name );

		$rows = Epicformbuilder_Db::query(
			'INSERT INTO {epicforms_owner_settings} ({owner_col}name, value) VALUES ({owner_value}%s, %s) ON DUPLICATE KEY UPDATE {set value}',
			[ $name, maybe_serialize( $value ) ]
		);

		return is_int( $rows ) && $rows > 0;
	}

	/**
	 * Replaces a setting's value only if it is still the expected one. One
	 * atomic statement; the stored serialized text must equal
	 * `maybe_serialize( $expected )` exactly.
	 *
	 * @since 1.6.0
	 *
	 * @param string $name     The setting name.
	 * @param mixed  $expected What the value must be now.
	 * @param mixed  $new      What to store.
	 *
	 * @return bool Whether the swap happened (or, when $new is the value
	 *              already stored, whether the value is the expected one).
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function compare_and_swap( string $name, $expected, $new ): bool { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.newFound -- The contract's name.
		global $wpdb;

		$owner    = Epicformbuilder_Owner::current();
		$expected = maybe_serialize( $expected );
		$new      = maybe_serialize( $new );

		if ( '' === $owner ) {
			if ( $expected === $new ) {
				// UPDATE counts changed rows, so a swap for the same text can't be told from a miss.
				return 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name = %s AND BINARY option_value = BINARY %s", $name, $expected ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The one place that may read wp_options directly.
			}

			$rows = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s", $new, $name, $expected ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The one place that may write wp_options directly.
			self::forget_option( $name );

			return 1 === $rows;
		}

		self::forget( $owner, $name );

		if ( $expected === $new ) {
			return 1 === (int) Epicformbuilder_Db::get_var( 'SELECT COUNT(*) FROM {epicforms_owner_settings} WHERE {owner} AND name = %s AND BINARY value = BINARY %s', [ $name, $expected ] );
		}

		return 1 === Epicformbuilder_Db::query( 'UPDATE {epicforms_owner_settings} SET value = %s WHERE {owner} AND name = %s AND BINARY value = BINARY %s', [ $new, $name, $expected ] );
	}

	/**
	 * Deletes a setting.
	 *
	 * @since 1.6.0
	 *
	 * @param string $name The setting name.
	 *
	 * @return bool Whether there was one to delete.
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function delete( string $name ): bool {
		$owner = Epicformbuilder_Owner::current();
		if ( '' === $owner ) {
			return delete_option( $name );
		}

		self::forget( $owner, $name );

		return 1 === Epicformbuilder_Db::delete( Epicformbuilder_Tables::OWNER_SETTINGS, [ 'name' => $name ] );
	}

	/**
	 * Deletes a setting only if it still has the expected value (to release
	 * a lock). One atomic statement; compared like compare_and_swap().
	 *
	 * @since 1.6.0
	 *
	 * @param string $name     The setting name.
	 * @param mixed  $expected What the value must be now.
	 *
	 * @return bool Whether it was deleted.
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function delete_if( string $name, $expected ): bool {
		global $wpdb;

		$owner    = Epicformbuilder_Owner::current();
		$expected = maybe_serialize( $expected );

		if ( '' === $owner ) {
			$rows = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND BINARY option_value = BINARY %s", $name, $expected ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The one place that may write wp_options directly.
			self::forget_option( $name );

			return 1 === $rows;
		}

		self::forget( $owner, $name );

		return 1 === Epicformbuilder_Db::query( 'DELETE FROM {epicforms_owner_settings} WHERE {owner} AND name = %s AND BINARY value = BINARY %s', [ $name, $expected ] );
	}

	/**
	 * The current owner's setting names that start with a prefix.
	 *
	 * @since 1.6.0
	 *
	 * @param string $prefix What the names start with (matched exactly, case included).
	 *
	 * @return string[] In name order.
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function names( string $prefix ): array {
		global $wpdb;

		$owner   = Epicformbuilder_Owner::current();
		$pattern = $wpdb->esc_like( $prefix ) . '%';

		if ( '' === $owner ) {
			$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE BINARY %s ORDER BY option_name", $pattern ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The one place that may read wp_options directly.
		} else {
			$names = Epicformbuilder_Db::get_col( 'SELECT name FROM {epicforms_owner_settings} WHERE {owner} AND name LIKE BINARY %s ORDER BY name', [ $pattern ] );
		}

		return array_map( 'strval', (array) $names );
	}

	/**
	 * Walks the settings of every owner, for maintenance. Works only inside
	 * `Epicformbuilder_Owner::across_owners()`.
	 *
	 * Rows come ordered by owner, then name, with owner '' (the `wp_options`
	 * names that start with $prefix) first. To read the next page, pass
	 * `cursor( $last_row )` as $after; anything else that isn't '' throws an
	 * InvalidArgumentException.
	 *
	 * @since 1.6.0
	 *
	 * @param string $prefix What the names start with (matched exactly, case included).
	 * @param string $after  '' for the first page, else the cursor of the last row seen.
	 * @param int    $limit  Most rows to return.
	 *
	 * @return array<int, array{owner: string, name: string, value: mixed}>
	 *
	 * @throws LogicException Outside across_owners().
	 */
	public static function scan( string $prefix, string $after = '', int $limit = 200 ): array {
		global $wpdb;

		if ( ! Epicformbuilder_Owner::in_across() ) {
			throw new LogicException( 'Epicformbuilder_Owner_Settings::scan() works only inside Epicformbuilder_Owner::across_owners().' );
		}

		$limit                            = max( 1, $limit );
		list( $after_owner, $after_name ) = self::parse_cursor( $after );
		$pattern                          = $wpdb->esc_like( $prefix ) . '%';
		$rows                             = [];

		// Owner '': the wp_options names.
		if ( '' === $after_owner ) {
			$found = (array) $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE BINARY %s AND option_name > %s ORDER BY option_name LIMIT %d", $pattern, $after_name, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The one place that may read wp_options directly.
			foreach ( $found as $row ) {
				$rows[] = [
					'owner' => '',
					'name'  => (string) $row['option_name'],
					'value' => maybe_unserialize( $row['option_value'] ),
				];
			}
		}

		// The rest of the owner the cursor stopped in.
		if ( '' !== $after_owner && count( $rows ) < $limit ) {
			$found = (array) Epicformbuilder_Owner::run_as(
				$after_owner,
				static function () use ( $pattern, $after_name, $limit ) {
					return Epicformbuilder_Db::get_results( 'SELECT name, value FROM {epicforms_owner_settings} WHERE {owner} AND name LIKE BINARY %s AND name > %s ORDER BY name LIMIT %d', [ $pattern, $after_name, $limit ] );
				}
			);
			foreach ( $found as $row ) {
				$rows[] = [
					'owner' => $after_owner,
					'name'  => (string) $row['name'],
					'value' => maybe_unserialize( $row['value'] ),
				];
			}
		}

		// Every owner after it.
		if ( count( $rows ) < $limit ) {
			$found = (array) Epicformbuilder_Db::get_results( 'SELECT {owner_select} AS o, name, value FROM {epicforms_owner_settings} WHERE {owner} AND {owner_after} AND name LIKE BINARY %s ORDER BY o, name LIMIT %d', [ $after_owner, $pattern, $limit - count( $rows ) ] );
			foreach ( $found as $row ) {
				$rows[] = [
					'owner' => (string) $row['o'],
					'name'  => (string) $row['name'],
					'value' => maybe_unserialize( $row['value'] ),
				];
			}
		}

		return $rows;
	}

	/**
	 * The cursor that continues a scan() after a row: the row's owner and
	 * name, joined by a newline.
	 *
	 * @since 1.6.0
	 *
	 * @param array $row A row scan() returned.
	 *
	 * @return string
	 */
	public static function cursor( array $row ): string {
		return $row['owner'] . "\n" . $row['name'];
	}

	/**
	 * Deletes everything of one owner that lives in settings: its rows in the
	 * `epicforms_owner_settings` table, and its transients in `wp_options`
	 * (`_transient_epicforms_*~<owner>` and their timeouts, which is how
	 * `Epicformbuilder_Owner::key()` names them).
	 *
	 * With an external object cache transients live in the cache, not in
	 * `wp_options`, and can't be listed from here; every transient core writes
	 * has an expiry, so they go on their own.
	 *
	 * When a delete fails it throws a RuntimeException naming the table and the
	 * database error; the transients are then left for a retry.
	 *
	 * Called by `Epicformbuilder_Owner::erase()`. Works whoever the current
	 * owner is.
	 *
	 * @since 1.6.0
	 *
	 * @param string $owner An owner id, never ''.
	 *
	 * @return void
	 *
	 * @throws InvalidArgumentException For '' or a malformed owner.
	 */
	public static function erase_owner( string $owner ): void {
		global $wpdb;

		if ( '' === $owner ) {
			throw new InvalidArgumentException( 'The settings of owner "" are the site\'s options and are never erased.' );
		}

		// run_as() refuses a malformed owner, so the LIKE patterns below only ever see a valid one.
		Epicformbuilder_Owner::run_as(
			$owner,
			static function () {
				if ( ! Epicformbuilder_Db::owner_ready( Epicformbuilder_Tables::OWNER_SETTINGS ) ) {
					return;
				}
				self::delete_rows();
			}
		);
		unset( self::$memo[ $owner ] );

		$suffix = $wpdb->esc_like( '~' . $owner );
		foreach ( [ '_transient_epicforms_', '_transient_timeout_epicforms_' ] as $prefix ) {
			$pattern = $wpdb->esc_like( $prefix ) . '%' . $suffix;

			// BINARY keeps the match exact, so owners 'a' and 'A' are never mixed up. The names are read first only to drop what WordPress cached about them.
			$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE BINARY %s", $pattern ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The one place that may read wp_options directly.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE BINARY %s", $pattern ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The one place that may write wp_options directly.

			foreach ( (array) $names as $name ) {
				wp_cache_delete( (string) $name, 'options' );
			}
		}
		wp_cache_delete( 'notoptions', 'options' );
		wp_cache_delete( 'alloptions', 'options' );
	}

	/**
	 * Deletes every settings row of the current owner, in batches.
	 *
	 * @return void
	 *
	 * @throws RuntimeException When a batch fails, naming the table and the database error.
	 */
	private static function delete_rows(): void {
		global $wpdb;

		do {
			$deleted = Epicformbuilder_Db::query( 'DELETE FROM {epicforms_owner_settings} WHERE {owner} LIMIT %d', [ self::ERASE_BATCH ] );
			if ( false === $deleted ) {
				throw new RuntimeException( esc_html( "Erasing an owner stopped: deleting from epicforms_owner_settings failed ({$wpdb->last_error}). Some of the owner's data remains; call erase() again." ) );
			}
		} while ( $deleted >= self::ERASE_BATCH );
	}

	/**
	 * Forgets the request memo.
	 *
	 * @internal Called by Epicformbuilder_Owner::reset(), and when the current
	 *           site changes.
	 *
	 * @since 1.6.0
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$memo = [];
	}

	/**
	 * Splits a scan() cursor.
	 *
	 * @param string $after The cursor, or ''.
	 *
	 * @return array{0: string, 1: string} Owner and name.
	 *
	 * @throws InvalidArgumentException When it isn't a cursor.
	 */
	private static function parse_cursor( string $after ): array {
		if ( '' === $after ) {
			return [ '', '' ];
		}

		$at = strpos( $after, "\n" );
		if ( false === $at ) {
			throw new InvalidArgumentException( 'Malformed scan cursor.' );
		}

		return [ substr( $after, 0, $at ), substr( $after, $at + 1 ) ];
	}

	/**
	 * Forgets one memoised setting.
	 *
	 * @param string $owner The owner.
	 * @param string $name  The setting name.
	 *
	 * @return void
	 */
	private static function forget( string $owner, string $name ): void {
		unset( self::$memo[ $owner ][ $name ] );
		self::secrets_changed();
	}

	/**
	 * Drops the log masker's kept secrets: a stored setting may be one.
	 *
	 * @return void
	 */
	private static function secrets_changed(): void {
		// Loaded after this file, by the plugin's main class.
		if ( class_exists( 'Epicformbuilder_Services_Log_Masker', false ) ) {
			Epicformbuilder_Services_Log_Masker::reset();
		}
	}

	/**
	 * Drops what WordPress cached about an option after a direct write: its
	 * own entry, the "no such option" list and the autoloaded options.
	 *
	 * @param string $name The option name.
	 *
	 * @return void
	 */
	private static function forget_option( string $name ): void {
		wp_cache_delete( $name, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		wp_cache_delete( 'alloptions', 'options' );
		self::secrets_changed();
	}
}
