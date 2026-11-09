<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-file-storage.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-uploads.php';

/**
 * The `local` storage backend: a private folder in this site's uploads
 * directory, `wp-content/uploads/epicforms/files/<form uid>/<uuid>.<ext>`.
 *
 * Not the Media Library: attachments there get a public URL, show up for
 * every user who can upload media, and are copied by many backup and CDN
 * plugins - wrong for what visitors send through a form. The folder is
 * closed to the web (Epicformbuilder_Services_Uploads: `.htaccess` deny +
 * `index.php` in every directory), file names are random UUIDs, and the
 * files are only served through the administrators' download link.
 *
 * The locator is `[ 'path' => '<form uid>/<uuid>.<ext>' ]`, relative to the
 * folder, so files survive a change of domain or uploads URL.
 *
 * @since 1.2.0
 */
class Epicformbuilder_File_Storage_Local extends Epicformbuilder_File_Storage {

	/**
	 * Backend id.
	 *
	 * @var string
	 */
	public const ID = 'local';

	/**
	 * Shape of a stored file's relative path.
	 *
	 * @var string
	 */
	private const PATH_PATTERN = '#^[A-Za-z0-9_-]{1,64}/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.[a-z0-9]{1,8}$#D';

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return self::ID;
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return __( 'This website (private folder)', 'epicforms' );
	}

	/**
	 * The folder every local upload lives in, with a trailing slash.
	 *
	 * @return string
	 */
	public static function directory(): string {
		return Epicformbuilder_Services_Uploads::base_dir() . Epicformbuilder_Services_Uploads::FILES . '/';
	}

	/**
	 * Copies the file into the form's private folder.
	 *
	 * @param string $path  Readable local file.
	 * @param array  $file  See Epicformbuilder_File_Storage::put().
	 * @param mixed  $field The File field.
	 *
	 * @return array|WP_Error
	 */
	public function put( string $path, array $file, $field ) {
		$form = (string) ( $file['form'] ?? '' );
		$name = (string) ( $file['name'] ?? '' );
		$rel  = $form . '/' . $name;

		if ( 1 !== preg_match( self::PATH_PATTERN, $rel ) ) {
			return self::failed();
		}

		Epicformbuilder_Services_Uploads::ensure_protected();

		$directory = self::directory() . $form;

		if ( ! Epicformbuilder_Services_Uploads::ensure_private_directory( $directory ) ) {
			return self::failed();
		}

		$target = trailingslashit( $directory ) . $name;
		$size   = (int) filesize( $path );

		if ( ! @copy( $path, $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a failed copy is reported to the visitor as a fixed message, never with the OS error.
			return self::failed();
		}

		clearstatcache( true, $target );

		if ( (int) filesize( $target ) !== $size ) {
			wp_delete_file( $target );

			return self::failed();
		}

		// Same permissions wp_handle_upload() gives an upload: the directory's, minus execute.
		$stat = stat( $directory );

		if ( false !== $stat ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- matching wp_handle_upload(); WP_Filesystem is not initialised on the front end.
			chmod( $target, $stat['mode'] & 0000666 );
		}

		return [ 'path' => $rel ];
	}

	/**
	 * Deletes the file; a missing one counts as gone.
	 *
	 * @param array $locator Locator put() returned.
	 *
	 * @return bool
	 */
	public function delete( array $locator ): bool {
		$path = self::path_of( $locator );

		if ( null === $path ) {
			return false;
		}

		if ( ! file_exists( $path ) ) {
			return true;
		}

		$real      = realpath( $path );
		$real_base = realpath( self::directory() );

		if ( false === $real || false === $real_base || ! is_file( $real )
			|| 0 !== strpos( wp_normalize_path( $real ), trailingslashit( wp_normalize_path( $real_base ) ) ) ) {
			return false;
		}

		wp_delete_file( $real );

		return ! file_exists( $real );
	}

	/**
	 * The file's absolute path, only inside the private folder.
	 *
	 * @param array $locator Locator put() returned.
	 *
	 * @return string|WP_Error
	 */
	public function get( array $locator ) {
		$path      = self::path_of( $locator );
		$real      = null === $path ? false : realpath( $path );
		$real_base = realpath( self::directory() );

		if ( false === $real || false === $real_base || ! is_file( $real ) || ! is_readable( $real )
			|| 0 !== strpos( wp_normalize_path( $real ), trailingslashit( wp_normalize_path( $real_base ) ) ) ) {
			return new WP_Error( 'epicforms_file_unavailable', __( 'This file is no longer stored on this website.', 'epicforms' ) );
		}

		return $real;
	}

	/**
	 * The absolute path of a locator, or null when it isn't one this backend
	 * wrote (anything outside the folder, `..`, other names).
	 *
	 * @param array $locator Locator.
	 *
	 * @return string|null
	 */
	public static function path_of( array $locator ): ?string {
		$rel = isset( $locator['path'] ) && is_string( $locator['path'] ) ? $locator['path'] : '';

		return 1 === preg_match( self::PATH_PATTERN, $rel ) ? self::directory() . $rel : null;
	}

	/**
	 * The fixed visitor-facing failure.
	 *
	 * @return WP_Error
	 */
	private static function failed(): WP_Error {
		return new WP_Error(
			'epicforms_file_storage_failed',
			__( 'The file could not be uploaded. Please try again.', 'epicforms' ),
			[ 'status' => 500 ]
		);
	}
}
