<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which uploaded files Epic Forms accepts, and how they are named and served.
 *
 * One list for every storage backend, so an identically configured File
 * field behaves the same whether its files stay on this site or go to an
 * add-on's bucket. Deliberately plugin-owned rather than derived from
 * get_allowed_mime_types(): WordPress's `upload_mimes` filter is public, and
 * a plugin widening it for logged-in authors must not widen what anonymous
 * visitors can upload here.
 *
 * Two layers:
 * - ALLOWED_EXTENSIONS, filterable through `epicforms_allowed_upload_extensions`
 *   (a site may narrow it, or add a type it needs);
 * - DENIED_EXTENSIONS, which no filter can re-enable: anything a web server
 *   might execute (PHP, CGI scripts, server config files) or a browser
 *   renders as active content in the site's origin (HTML, SVG, JavaScript,
 *   XML). A name carrying a denied extension anywhere (`shell.php.jpg`) is
 *   refused too, whatever its last extension says.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_File_Types {

	/**
	 * Extensions an upload may be stored under by default.
	 *
	 * @var string[]
	 */
	public const ALLOWED_EXTENSIONS = [
		'png',
		'jpg',
		'jpeg',
		'gif',
		'webp',
		'avif',
		'bmp',
		'tif',
		'tiff',
		'heic',
		'pdf',
		'txt',
		'csv',
		'rtf',
		'doc',
		'docx',
		'xls',
		'xlsx',
		'ppt',
		'pptx',
		'odt',
		'ods',
		'odp',
		'zip',
		'tar',
		'rar',
		'7z',
		'mp3',
		'm4a',
		'wav',
		'mp4',
		'mov',
		'avi',
	];

	/**
	 * Extensions never accepted, whatever the filters say.
	 *
	 * @var string[]
	 */
	public const DENIED_EXTENSIONS = [
		// Server-side code and anything a misconfigured server might run.
		'php',
		'php2',
		'php3',
		'php4',
		'php5',
		'php6',
		'php7',
		'php8',
		'phtml',
		'pht',
		'phps',
		'phar',
		'inc',
		'cgi',
		'pl',
		'py',
		'pyc',
		'rb',
		'sh',
		'bash',
		'asp',
		'aspx',
		'ashx',
		'asmx',
		'cer',
		'jsp',
		'jspx',
		'cfm',
		'shtml',
		'shtm',
		'stm',
		'exe',
		'com',
		'bat',
		'cmd',
		'msi',
		'dll',
		'scr',
		'vbs',
		'vbe',
		'ps1',
		'jar',
		'war',
		'so',
		'bin',
		// Server configuration.
		'htaccess',
		'htpasswd',
		'ini',
		// Active content a browser renders in the site's origin.
		'html',
		'htm',
		'xhtml',
		'xht',
		'mht',
		'mhtml',
		'svg',
		'svgz',
		'xml',
		'xsl',
		'xslt',
		'js',
		'mjs',
		'swf',
		'hta',
	];

	/**
	 * Extensions a server may run even when they are not the last one
	 * (Apache's multi-extension handling: `shell.php.jpg`). A name carrying
	 * one of these anywhere is refused.
	 *
	 * @var string[]
	 */
	public const SERVER_EXECUTABLE = [
		'php',
		'php2',
		'php3',
		'php4',
		'php5',
		'php6',
		'php7',
		'php8',
		'phtml',
		'pht',
		'phps',
		'phar',
		'cgi',
		'pl',
		'py',
		'asp',
		'aspx',
		'jsp',
		'shtml',
		'htaccess',
	];

	/**
	 * Content types the allowlisted extensions are stored with (plugin-owned,
	 * for the same reason the list is).
	 *
	 * @var array<string, string>
	 */
	public const CONTENT_TYPES = [
		'png'  => 'image/png',
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'gif'  => 'image/gif',
		'webp' => 'image/webp',
		'avif' => 'image/avif',
		'bmp'  => 'image/bmp',
		'tif'  => 'image/tiff',
		'tiff' => 'image/tiff',
		'heic' => 'image/heic',
		'pdf'  => 'application/pdf',
		'txt'  => 'text/plain',
		'csv'  => 'text/csv',
		'rtf'  => 'application/rtf',
		'doc'  => 'application/msword',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'xls'  => 'application/vnd.ms-excel',
		'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		'ppt'  => 'application/vnd.ms-powerpoint',
		'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
		'odt'  => 'application/vnd.oasis.opendocument.text',
		'ods'  => 'application/vnd.oasis.opendocument.spreadsheet',
		'odp'  => 'application/vnd.oasis.opendocument.presentation',
		'zip'  => 'application/zip',
		'tar'  => 'application/x-tar',
		'rar'  => 'application/vnd.rar',
		'7z'   => 'application/x-7z-compressed',
		'mp3'  => 'audio/mpeg',
		'm4a'  => 'audio/mp4',
		'wav'  => 'audio/wav',
		'mp4'  => 'video/mp4',
		'mov'  => 'video/quicktime',
		'avi'  => 'video/x-msvideo',
	];

	/**
	 * The extensions accepted on this site: the filtered allowlist minus the
	 * denylist.
	 *
	 * @return string[] Lowercase extensions without a leading dot.
	 */
	public static function allowed(): array {
		/**
		 * Filters the extensions an uploaded file may be stored under.
		 *
		 * Narrowing the list is always safe. Adding to it is a decision with
		 * security consequences; types a server could execute or a browser
		 * renders as active content (DENIED_EXTENSIONS: PHP, HTML, SVG,
		 * JavaScript, ...) are refused anyway.
		 *
		 * @since 1.2.0
		 *
		 * @param string[] $extensions Lowercase extensions without a leading dot.
		 */
		$list = (array) apply_filters( 'epicforms_allowed_upload_extensions', self::ALLOWED_EXTENSIONS );
		$list = array_map( static fn( $ext ) => strtolower( ltrim( trim( (string) $ext ), '.' ) ), $list );

		return array_values( array_unique( array_filter( $list, static fn( $ext ) => '' !== $ext && ! in_array( $ext, self::DENIED_EXTENSIONS, true ) ) ) );
	}

	/**
	 * Whether a file name ends in a denied extension, or carries a
	 * server-executable one anywhere (`a.php.jpg`, `.htaccess`).
	 *
	 * @param string $name Declared file name.
	 *
	 * @return bool
	 */
	public static function has_denied_extension( string $name ): bool {
		$parts = explode( '.', strtolower( wp_basename( str_replace( '\\', '/', $name ) ) ) );

		$first = array_shift( $parts ); // The part before the first dot is the name itself...

		if ( [] === $parts ) {
			return false;
		}

		if ( '' === $first && 1 === count( $parts ) && in_array( $parts[0], self::DENIED_EXTENSIONS, true ) ) {
			return true; // ...unless it is a dot file such as `.htaccess`.
		}

		if ( in_array( trim( (string) end( $parts ) ), self::DENIED_EXTENSIONS, true ) ) {
			return true;
		}

		foreach ( $parts as $part ) {
			if ( in_array( trim( $part ), self::SERVER_EXECUTABLE, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Decides the stored extension from the uploaded bytes and the declared
	 * name.
	 *
	 * The request's declared MIME type is never consulted. WordPress's
	 * wp_check_filetype_and_ext() sniffs the real content (images by their
	 * header, other files through fileinfo where available) against a mime
	 * map built only from this class's own list, so neither `upload_mimes`
	 * nor the declared type can widen it. Its own `wp_check_filetype_and_ext`
	 * filter can still re-approve a file, which is why the result is checked
	 * against allowed() and the denylist afterwards.
	 *
	 * @param string $path Absolute path to the uploaded file.
	 * @param string $name Declared file name.
	 *
	 * @return string|null Lowercase extension, or null when the file is refused.
	 */
	public static function extension_for_upload( string $path, string $name ): ?string {
		if ( self::has_denied_extension( $name ) ) {
			return null;
		}

		$allowed = self::allowed();
		$mimes   = [];

		foreach ( $allowed as $ext ) {
			$mimes[ $ext ] = self::content_type( $ext );
		}

		$checked   = wp_check_filetype_and_ext( $path, wp_basename( $name ), $mimes );
		$extension = isset( $checked['ext'] ) && is_string( $checked['ext'] ) ? strtolower( $checked['ext'] ) : '';

		if ( '' === $extension || ! in_array( $extension, $allowed, true ) || in_array( $extension, self::DENIED_EXTENSIONS, true ) ) {
			return null;
		}

		return $extension;
	}

	/**
	 * The Content-Type a file with this extension is stored and served with.
	 *
	 * @param string $ext Lowercase extension.
	 *
	 * @return string `application/octet-stream` when unmapped.
	 */
	public static function content_type( string $ext ): string {
		return self::CONTENT_TYPES[ strtolower( $ext ) ] ?? 'application/octet-stream';
	}

	/**
	 * A safe display name for a declared file name: the last path segment,
	 * plain text, at most 255 characters; `$fallback` when nothing usable
	 * remains.
	 *
	 * @param string $name     Declared name.
	 * @param string $fallback Fallback (the stored name).
	 *
	 * @return string
	 */
	public static function display_name( string $name, string $fallback ): string {
		$name = sanitize_text_field( wp_basename( str_replace( '\\', '/', $name ) ) );
		$name = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 255 ) : substr( $name, 0, 255 );

		return '' !== $name ? $name : $fallback;
	}

	/**
	 * A Content-Disposition header value (RFC 6266 / 5987): always an
	 * attachment; `filename*` carries the exact name percent-encoded and
	 * `filename` a safe ASCII fallback, so no quote or control character
	 * can break out of either.
	 *
	 * @param string $name File name.
	 *
	 * @return string
	 */
	public static function disposition( string $name ): string {
		$fallback = (string) preg_replace( '/[^\x20-\x7E]|["\\\\]/', '_', remove_accents( $name ) );

		return 'attachment; filename="' . $fallback . "\"; filename*=UTF-8''" . rawurlencode( $name );
	}
}
