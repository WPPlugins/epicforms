<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The owner of the current request, and the helpers that scope keys and
 * folders by it.
 *
 * Fails closed: when the owner can't be told, `current()` throws
 * `Epicformbuilder_Owner_Unknown`. It never answers '' for "don't know".
 *
 * @since 1.6.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/owner
 */
final class Epicformbuilder_Owner {

	/**
	 * What an owner may look like, besides ''.
	 *
	 * @since 1.6.0
	 */
	private const FORMAT = '/^[A-Za-z0-9._:-]{1,64}$/D';

	/**
	 * Rows removed per statement by erase().
	 */
	private const ERASE_BATCH = 1000;

	/**
	 * Whether the provider filter has been read this request.
	 *
	 * @var bool
	 */
	private static $resolved = false;

	/**
	 * The provider, or null when the filter returned something that isn't one.
	 *
	 * @var Epicformbuilder_Owner_Provider|null
	 */
	private static $provider = null;

	/**
	 * Whether a provider problem has been logged this request.
	 *
	 * @var bool
	 */
	private static $logged = false;

	/**
	 * Whether the provider filter is being read or the provider is answering.
	 * A provider that asks for the owner then would recurse without end.
	 *
	 * @var bool
	 */
	private static $resolving = false;

	/**
	 * Owners set by run_as(); a null entry is an across_owners() frame.
	 *
	 * @var array<int, string|null>
	 */
	private static $stack = [];

	/**
	 * The owners of the forms of_form() has found: uid => owner.
	 *
	 * @var array<string, string>
	 */
	private static $form_owners = [];

	/**
	 * The owner of the current request.
	 *
	 * @since 1.6.0
	 *
	 * @return string '' or an owner id.
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function current(): string {
		if ( [] !== self::$stack ) {
			$top = end( self::$stack );
			if ( null === $top ) {
				throw new Epicformbuilder_Owner_Unknown( 'There is no current owner inside across_owners().' );
			}
			return $top;
		}

		// Asked again while the filter is read or the provider answers: a
		// provider (or a filter callback) that logs, or reads the owner or its
		// settings, would otherwise recurse until the stack overflows.
		if ( self::$resolving ) {
			self::log( 'the owner was asked for while the provider was being found or was answering; a provider must not use Epicformbuilder_Owner, the logger or owner settings', 'that call is refused' );
			throw new Epicformbuilder_Owner_Unknown( 'The owner was asked for while the provider was answering.' );
		}

		self::$resolving = true;
		try {
			$provider = self::provider();
			if ( null === $provider ) {
				throw new Epicformbuilder_Owner_Unknown( 'The owner of this request is unknown.' );
			}

			try {
				$owner = $provider->current();
			} catch ( Throwable $e ) {
				self::log( 'the provider threw ' . get_class( $e ) . ': ' . $e->getMessage() );
				throw new Epicformbuilder_Owner_Unknown( 'The owner of this request is unknown.', 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output; the previous exception is only chained.
			}
		} finally {
			self::$resolving = false;
		}

		if ( null === $owner ) {
			throw new Epicformbuilder_Owner_Unknown( 'The owner of this request is unknown.' );
		}
		if ( ! self::valid( $owner ) ) {
			self::log( 'the provider returned a malformed owner' );
			throw new Epicformbuilder_Owner_Unknown( 'The provider returned a malformed owner.' );
		}

		return $owner;
	}

	/**
	 * Whether current() would return.
	 *
	 * @since 1.6.0
	 *
	 * @return bool
	 */
	public static function known(): bool {
		try {
			self::current();
			return true;
		} catch ( Epicformbuilder_Owner_Unknown $e ) {
			return false;
		}
	}

	/**
	 * Runs a callback as an owner. Nests, and restores the previous owner
	 * even when the callback throws.
	 *
	 * @since 1.6.0
	 *
	 * @param string   $owner '' or an owner id.
	 * @param callable $callback    The work to do.
	 *
	 * @return mixed What $callback returns.
	 *
	 * @throws InvalidArgumentException When the owner is malformed.
	 */
	public static function run_as( string $owner, callable $callback ) {
		if ( ! self::valid( $owner ) ) {
			throw new InvalidArgumentException( 'Malformed owner.' );
		}

		return self::within( $owner, $callback );
	}

	/**
	 * Runs maintenance work that spans owners: queries get no owner
	 * condition, and current() throws inside.
	 *
	 * Every use is listed in scripts/owner-switch-uses.txt with a reason.
	 *
	 * @since 1.6.0
	 *
	 * @param callable $callback The work to do.
	 *
	 * @return mixed What $callback returns.
	 */
	public static function across_owners( callable $callback ) {
		return self::within( null, $callback );
	}

	/**
	 * Whether the code runs inside across_owners() (and not in a run_as()
	 * nested in it).
	 *
	 * @internal For Epicformbuilder_Db.
	 *
	 * @since 1.6.0
	 *
	 * @return bool
	 */
	public static function in_across(): bool {
		return [] !== self::$stack && null === end( self::$stack );
	}

	/**
	 * The owner of a published form or a draft, whoever the current owner is.
	 *
	 * For code that has only a form uid, such as a provider that finds the
	 * owner of a public request. A form's uid is unique (its draft is keyed by
	 * it), so the draft names the owner; the published rows are read only when
	 * there is no draft. A deleted form still has its owner. Found owners are
	 * kept for the request.
	 *
	 * Every use of across_owners() is listed in scripts/owner-switch-uses.txt.
	 *
	 * @since 1.6.0
	 *
	 * @param string $uid The form uid.
	 *
	 * @return string|null '' or an owner id; null when there is no such form.
	 */
	public static function of_form( string $uid ): ?string {
		if ( isset( self::$form_owners[ $uid ] ) ) {
			return self::$form_owners[ $uid ];
		}

		$owner = self::across_owners(
			static function () use ( $uid ) {
				// The drafts table is keyed by uid alone, so it has the one row that
				// names the owner; published revisions are only read when the draft
				// is gone. A row, not get_var(): wpdb::get_var() answers null for ''.
				foreach ( [ Epicformbuilder_Tables::FORM_DRAFTS, Epicformbuilder_Tables::FORMS ] as $table ) {
					$row = Epicformbuilder_Db::get_row( "SELECT {owner_select} AS form_owner FROM {{$table}} WHERE {owner} AND uid = %s LIMIT 1", [ $uid ] );
					if ( null !== $row ) {
						return (string) $row['form_owner'];
					}
				}

				return null;
			}
		);

		// A miss isn't kept: the form may be created later in the request.
		if ( null !== $owner ) {
			self::$form_owners[ $uid ] = $owner;
		}

		return $owner;
	}

	/**
	 * Scopes a cache or transient key by the current owner.
	 *
	 * @since 1.6.0
	 *
	 * @param string $key The key.
	 *
	 * @return string The key itself for owner '', else "{key}~{owner}".
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function key( string $key ): string {
		$owner = self::current();

		return '' === $owner ? $key : $key . '~' . $owner;
	}

	/**
	 * The uploads sub-folder of the current owner, with a trailing slash.
	 *
	 * @since 1.6.0
	 *
	 * @return string '' for owner '', else 'o-' and a hash of the owner.
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function folder(): string {
		$owner = self::current();

		return '' === $owner ? '' : 'o-' . substr( hash( 'sha256', $owner ), 0, 32 ) . '/';
	}

	/**
	 * Deletes everything stored for one owner: its rows in every owned table,
	 * its settings, its transients and its uploads folder. For an add-on to
	 * call once an owner is gone for good, from a job or the CLI, where the
	 * current owner is usually unknown (this sets it).
	 *
	 * Fires `epicforms_owner_erase` first, while the core rows still exist, so
	 * Pro and add-ons can erase their own data. Nothing of owner '' or of any
	 * other owner is touched. Form pages (WordPress posts) exist only for
	 * owner '', which can't be erased, so there are none to remove.
	 *
	 * When a delete fails it throws a RuntimeException naming the table and the
	 * database error. The action has fired and some data may be gone, but the
	 * uploads folder is kept, so erase() can be called again to finish.
	 *
	 * With an external object cache the owner's transients can't be listed;
	 * they expire on their own (every transient core writes has an expiry).
	 *
	 * @since 1.6.0
	 *
	 * @param string $owner The owner to erase; never ''.
	 *
	 * @return void
	 *
	 * @throws InvalidArgumentException For '' or a malformed owner; nothing fires or is deleted then.
	 */
	public static function erase( string $owner ): void {
		if ( '' === $owner ) {
			throw new InvalidArgumentException( 'Owner "" is the site itself and can\'t be erased.' );
		}
		if ( ! self::valid( $owner ) ) {
			throw new InvalidArgumentException( 'Malformed owner.' );
		}

		/**
		 * Fires before core deletes an owner's data, while its rows still
		 * exist, so an add-on can erase its own data for the owner.
		 *
		 * @since 1.6.0
		 *
		 * @param string $owner The owner being erased; never ''.
		 */
		do_action( 'epicforms_owner_erase', $owner );

		self::run_as(
			$owner,
			static function () {
				foreach ( Epicformbuilder_Db::owned_tables() as $table ) {
					// Nothing can belong to this owner in a table without the column.
					// Its settings go in Owner_Settings::erase_owner(), with the transients.
					if ( Epicformbuilder_Tables::OWNER_SETTINGS === $table || ! Epicformbuilder_Db::owner_ready( $table ) ) {
						continue;
					}

					if ( Epicformbuilder_Tables::FORMS === $table ) {
						self::forget_form_caches();
					}

					self::delete_rows( $table );
				}
			}
		);

		Epicformbuilder_Owner_Settings::erase_owner( $owner );

		// What of_form() remembered about this owner's forms would otherwise outlive them.
		self::$form_owners = array_filter(
			self::$form_owners,
			static function ( $found ) use ( $owner ) {
				return $found !== $owner;
			}
		);

		self::remove_folder( $owner );
	}

	/**
	 * Forgets everything core keeps per request: the resolved provider and
	 * its log-once flag, the owners of_form() found, the owned-tables list of Epicformbuilder_Db, the
	 * settings memo of Epicformbuilder_Owner_Settings, the per-owner settings
	 * cache of Epicformbuilder_Services_Settings, the
	 * log folders of Epicformbuilder_Services_Logger, and
	 * whatever later features add.
	 *
	 * For tests that simulate several requests in one process.
	 *
	 * @since 1.6.0
	 *
	 * @return void
	 *
	 * @throws LogicException Inside run_as() or across_owners().
	 */
	public static function reset(): void {
		if ( [] !== self::$stack ) {
			throw new LogicException( 'Epicformbuilder_Owner::reset() cannot run inside run_as() or across_owners().' );
		}

		self::$resolved    = false;
		self::$provider    = null;
		self::$logged      = false;
		self::$resolving   = false;
		self::$form_owners = [];
		Epicformbuilder_Db::reset();
		Epicformbuilder_Owner_Settings::reset();
		// Loaded after this file, by the plugin's main class.
		if ( class_exists( 'Epicformbuilder_Services_Settings', false ) ) {
			Epicformbuilder_Services_Settings::reset();
		}
		if ( class_exists( 'Epicformbuilder_Services_Logger', false ) ) {
			Epicformbuilder_Services_Logger::reset();
		}
	}

	/**
	 * Deletes every row of the current owner from an owned table, in batches.
	 *
	 * @param string $table An owned table, unprefixed.
	 *
	 * @return void
	 *
	 * @throws RuntimeException When a batch fails, naming the table and the database error.
	 */
	private static function delete_rows( string $table ): void {
		global $wpdb;

		do {
			$deleted = Epicformbuilder_Db::query( "DELETE FROM {{$table}} WHERE {owner} LIMIT %d", [ self::ERASE_BATCH ] );
			if ( false === $deleted ) {
				throw new RuntimeException( esc_html( "Erasing an owner stopped: deleting from {$table} failed ({$wpdb->last_error}). Some of the owner's data remains; call erase() again." ) );
			}
		} while ( $deleted >= self::ERASE_BATCH );
	}

	/**
	 * Drops the object-cache entry of every form of the current owner (the
	 * published forms' cache is keyed by uid, in the current owner's key).
	 *
	 * @return void
	 */
	private static function forget_form_caches(): void {
		foreach ( [ Epicformbuilder_Tables::FORMS, Epicformbuilder_Tables::FORM_DRAFTS ] as $table ) {
			if ( ! Epicformbuilder_Db::owner_ready( $table ) ) {
				continue;
			}
			foreach ( (array) Epicformbuilder_Db::get_col( "SELECT DISTINCT uid FROM {{$table}} WHERE {owner}" ) as $uid ) {
				wp_cache_delete( self::key( (string) $uid ), 'epicforms_forms' );
			}
		}
	}

	/**
	 * Deletes an owner's uploads folder, `uploads/epicforms/o-<hash>/`,
	 * with everything in it. Nothing else: the path is rebuilt from the
	 * owner, must be a direct child of the install folder, and symbolic
	 * links are removed, not followed.
	 *
	 * @param string $owner A valid owner, never ''.
	 *
	 * @return void
	 */
	private static function remove_folder( string $owner ): void {
		$folder = self::run_as( $owner, [ self::class, 'folder' ] );
		if ( 1 !== preg_match( '/^o-[0-9a-f]{32}\/$/', $folder ) ) {
			return;
		}

		$install = realpath( Epicformbuilder_Services_Uploads::install_dir() );
		$target  = Epicformbuilder_Services_Uploads::install_dir() . $folder;
		if ( false === $install || ! is_dir( $target ) || is_link( rtrim( $target, '/' ) ) ) {
			return;
		}

		$real = realpath( $target );
		if ( false === $real || dirname( $real ) !== $install || basename( $real ) !== rtrim( $folder, '/' ) ) {
			return;
		}

		self::remove_tree( $real );
	}

	/**
	 * Removes a directory and everything below it. WP_Filesystem isn't
	 * initialised in a job or the CLI, so this uses plain file functions.
	 *
	 * @param string $directory Absolute path of a directory.
	 *
	 * @return void
	 */
	private static function remove_tree( string $directory ): void {
		$entries = scandir( $directory );
		foreach ( false === $entries ? [] : $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			$path = $directory . '/' . $entry;
			if ( is_dir( $path ) && ! is_link( $path ) ) {
				self::remove_tree( $path );
			} else {
				wp_delete_file( $path );
			}
		}

		rmdir( $directory ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- WP_Filesystem is not initialised in a job or the CLI.
	}

	/**
	 * Pushes a frame, runs the callback, pops the frame.
	 *
	 * @param string|null $owner The owner, or null for an across frame.
	 * @param callable    $callback    The work to do.
	 *
	 * @return mixed
	 */
	private static function within( ?string $owner, callable $callback ) {
		self::$stack[] = $owner;
		$depth         = count( self::$stack );

		try {
			return $callback();
		} finally {
			array_splice( self::$stack, $depth - 1 );
		}
	}

	/**
	 * Reads the provider filter once. It is marked read first, so a filter
	 * callback that asks for the owner doesn't read it again.
	 *
	 * @return Epicformbuilder_Owner_Provider|null Null when the filter value isn't a provider.
	 */
	private static function provider(): ?Epicformbuilder_Owner_Provider {
		if ( ! self::$resolved ) {
			self::$resolved = true;

			$provider = apply_filters( 'epicforms_owner_provider', new Epicformbuilder_Owner_Provider_Empty() );

			if ( $provider instanceof Epicformbuilder_Owner_Provider ) {
				self::$provider = $provider;
			} else {
				self::$provider = null;
				self::log( 'the epicforms_owner_provider filter returned something that is not an Epicformbuilder_Owner_Provider' );
			}
		}

		return self::$provider;
	}

	/**
	 * Whether a value is '' or a well-formed owner id.
	 *
	 * @param mixed $owner The value.
	 *
	 * @return bool
	 */
	private static function valid( $owner ): bool {
		return is_string( $owner ) && ( '' === $owner || 1 === preg_match( self::FORMAT, $owner ) );
	}

	/**
	 * Logs a provider problem, once per request.
	 *
	 * @param string $what    What went wrong.
	 * @param string $outcome What core does about it.
	 *
	 * @return void
	 */
	private static function log( string $what, string $outcome = 'owner-scoped requests are refused' ): void {
		if ( self::$logged ) {
			return;
		}
		self::$logged = true;
		error_log( 'EpicForms owner: ' . $what . '; ' . $outcome . '.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}
