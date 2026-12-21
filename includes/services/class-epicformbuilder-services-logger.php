<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Service class for handling logging for the application.
 */
class Epicformbuilder_Services_Logger {

	public const LEVEL_INFO = 'info';

	public const LEVEL_ERROR = 'error';

	/**
	 * How many days Debug logging stays on once switched on.
	 *
	 * @since 1.7.0
	 */
	public const DEBUG_DAYS = 7;

	/**
	 * Logged request and response bodies are cut to this many bytes.
	 *
	 * @since 1.7.0
	 */
	public const MAX_BODY_BYTES = 65536;

	/**
	 * Log folders already resolved (and created) this request, by owner.
	 *
	 * The key is the owner, or '' for the install folder, which also serves
	 * a request whose owner can't be told.
	 *
	 * @var array<string, string>
	 */
	private static $directories = [];

	/**
	 * True while a line is being written. Masking runs the
	 * epicforms_log_secrets filter, and whatever an add-on does there
	 * (logging, a tagged request, an epicforms_* WP_Error) must not log again.
	 *
	 * @var bool
	 */
	private static $writing = false;

	/**
	 * Holds the singleton instance of the logger.
	 *
	 * @since 1.0.0
	 * @var Epicformbuilder_Services_Logger|null
	 */
	private static $instance = null;

	/**
	 * Private constructor to prevent direct instantiation.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {}

	/**
	 * Private clone method to prevent cloning of the instance.
	 *
	 * @since 1.0.0
	 */
	private function __clone() {}

	/**
	 * Retrieves the singleton instance of the logger.
	 *
	 * Touches no folder: where a message goes depends on the owner at the time
	 * it is logged, so the folder is resolved on first use, in directory().
	 *
	 * @since 1.0.0
	 *
	 * @return Epicformbuilder_Services_Logger The singleton instance of the logger.
	 */
	public static function get_instance(): Epicformbuilder_Services_Logger {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * The folder the current owner's log files are kept in, with a trailing
	 * slash. It is created on first use.
	 *
	 * An owner other than '' has a folder of its own; the owner '' has
	 * wp-content/uploads/epicforms/logs/, as always. When the owner can't be
	 * told (or inside across_owners()) the install folder is used, so a
	 * message is never lost and never lands in some owner's files.
	 *
	 * @since 1.6.0
	 *
	 * @return string Absolute path.
	 */
	public static function directory(): string {
		try {
			$owner = Epicformbuilder_Owner::current();
			$base  = Epicformbuilder_Services_Uploads::base_dir();
		} catch ( Epicformbuilder_Owner_Unknown $e ) {
			$owner = '';
			$base  = Epicformbuilder_Services_Uploads::install_dir();
		}

		if ( isset( self::$directories[ $owner ] ) ) {
			return self::$directories[ $owner ];
		}

		$dir = $base . 'logs/';

		if ( ! file_exists( $dir ) ) {
			// An owner's folder starts out with the same protection files as the install folder.
			if ( '' !== $owner ) {
				Epicformbuilder_Services_Uploads::ensure_protected();
			}
			wp_mkdir_p( $dir );
		}

		self::$directories[ $owner ] = $dir;

		return $dir;
	}

	/**
	 * Whether debug logging is on for whoever is logging.
	 *
	 * True while the owner setting debug_logging_until (Unix seconds) is in
	 * the future. With a current owner that is the owner's own setting. With
	 * none (the owner can't be told, or inside across_owners(), where
	 * maintenance jobs run) it is the setting of the site itself, owner '',
	 * which is also where directory() writes: the install folder.
	 *
	 * @since 1.7.0
	 *
	 * @return bool
	 */
	public static function debug_enabled(): bool {
		$read = static function () {
			$until = Epicformbuilder_Services_Settings::get_instance()->get(
				Epicformbuilder_Services_Settings::SETTING_DEBUG_LOGGING_UNTIL,
				0
			);

			return (int) $until > time();
		};

		if ( Epicformbuilder_Owner::known() ) {
			return $read();
		}

		return (bool) Epicformbuilder_Owner::run_as( '', $read );
	}

	/**
	 * The log file for a day, in the current owner's folder.
	 *
	 * The name carries a short hash that is not guessable from outside, so
	 * the file can't be fetched by URL even where the folder is exposed.
	 *
	 * @since 1.7.0
	 *
	 * @param string $day The day, Y-m-d, in site time.
	 *
	 * @return string Absolute path.
	 */
	public static function file_for( string $day ): string {
		$dir = self::directory();

		return $dir . $day . '-' . substr( wp_hash( 'epicforms-log|' . $dir . '|' . $day ), 0, 12 ) . '.log';
	}

	/**
	 * Forgets the resolved log folders.
	 *
	 * They are static and point inside the uploads directory of whichever
	 * site was current when they were resolved, so on multisite they have to
	 * be dropped whenever the current site changes. Epicformbuilder_Owner::reset()
	 * calls this too.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$instance    = null;
		self::$directories = [];
		Epicformbuilder_Services_Log_Masker::reset();
	}

	/**
	 * Writes a problem. Always written, whether debug logging is on or not.
	 *
	 * The context is masked by key name, and the finished line is masked by
	 * value for every registered secret plus $secrets.
	 *
	 * @since 1.7.0
	 *
	 * @param string   $code    A stable code, such as epicforms_mail_failed.
	 * @param string   $message What went wrong, in plain words.
	 * @param array    $context Details, kept as JSON.
	 * @param string[] $secrets Extra values to mask in this line.
	 *
	 * @return void
	 */
	public static function error( string $code, string $message, array $context = [], array $secrets = [] ): void {
		self::guarded(
			static function () use ( $code, $message, $context, $secrets ): void {
				self::write_error( $code, $message, $context, $secrets );
			}
		);
	}

	/**
	 * Runs one logging call unless a line is already being written, and
	 * swallows whatever it throws: logging must never be the thing that fails.
	 *
	 * @since 1.7.0
	 *
	 * @param callable $run The logging work.
	 *
	 * @return void
	 */
	private static function guarded( callable $run ): void {
		if ( self::$writing ) {
			return;
		}

		self::$writing = true;

		try {
			$run();
		} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Logging must never be the thing that fails.
			return;
		} finally {
			self::$writing = false;
		}
	}

	/**
	 * Writes an ERROR line. Callers hold the guard.
	 *
	 * @since 1.7.0
	 *
	 * @param string   $code    The code.
	 * @param string   $message What went wrong.
	 * @param array    $context Details.
	 * @param string[] $secrets Extra values to mask.
	 *
	 * @return void
	 */
	private static function write_error( string $code, string $message, array $context, array $secrets ): void {
		self::write(
			'ERROR',
			static function ( array $all ) use ( $code, $message, $context ): string {
				$masked = Epicformbuilder_Services_Log_Masker::mask_values( Epicformbuilder_Services_Log_Masker::mask_data( $context ), $all );

				return self::encode(
					[
						'code'    => $code,
						'message' => Epicformbuilder_Services_Log_Masker::mask_values( $message, $all ),
						'context' => empty( $masked ) ? (object) [] : $masked,
					],
					$code
				);
			},
			$secrets
		);
	}

	/**
	 * Hook target for epicforms_log_problem: tolerant of whatever an add-on
	 * passes, so a logging call never throws out of do_action().
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $code    The code.
	 * @param mixed $message What went wrong; anything but text is kept as
	 *                       its JSON, masked by name first.
	 * @param mixed $context Details; a non-array value is kept under 'data'.
	 *
	 * @return void
	 */
	public static function log_problem( $code = '', $message = '', $context = [] ): void {
		try {
			$code = is_scalar( $code ) ? (string) $code : '';
			if ( null === $message || is_scalar( $message ) ) {
				$text = (string) $message;
			} else {
				$text = (string) wp_json_encode( Epicformbuilder_Services_Log_Masker::mask_data( $message ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
			}
			if ( null === $context ) {
				$context = [];
			}

			self::error( $code, $text, is_array( $context ) ? $context : [ 'data' => $context ] );
		} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Logging must never be the thing that fails.
			return;
		}
	}

	/**
	 * Writes a debug line, only while debug logging is on.
	 *
	 * @since 1.7.0
	 *
	 * @param string   $message What happened.
	 * @param array    $context Details, kept as one line of JSON.
	 * @param string[] $secrets Extra values to mask in this line.
	 *
	 * @return void
	 */
	public static function debug( string $message, array $context = [], array $secrets = [] ): void {
		self::guarded(
			static function () use ( $message, $context, $secrets ): void {
				self::write_debug( $message, $context, $secrets );
			}
		);
	}

	/**
	 * Writes an INFO line while debug logging is on. Callers hold the guard.
	 *
	 * @since 1.7.0
	 *
	 * @param string   $message What happened.
	 * @param array    $context Details.
	 * @param string[] $secrets Extra values to mask.
	 *
	 * @return void
	 */
	private static function write_debug( string $message, array $context, array $secrets ): void {
		if ( ! self::debug_enabled() ) {
			return;
		}

		self::write(
			'INFO',
			static function ( array $all ) use ( $message, $context ): string {
				$body = (string) Epicformbuilder_Services_Log_Masker::mask_values( $message, $all );
				if ( ! empty( $context ) ) {
					$body .= ' ' . self::encode( Epicformbuilder_Services_Log_Masker::mask_values( Epicformbuilder_Services_Log_Masker::mask_data( $context ), $all ), '' );
				}

				return $body;
			},
			$secrets
		);
	}

	/**
	 * Encodes a value as one line of JSON that always succeeds.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed  $value The value.
	 * @param string $code  The code to keep in the fallback.
	 *
	 * @return string
	 */
	private static function encode( $value, string $code ): string {
		$json = wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );

		if ( false === $json ) {
			$json = wp_json_encode(
				[
					'code'    => $code,
					'message' => '(unencodable)',
				],
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
			);
		}

		// JSON escapes line breaks, so this holds; guard anyway.
		return str_replace( [ "\r", "\n" ], ' ', (string) $json );
	}

	/**
	 * Appends one masked line to today's file.
	 *
	 * The site's secrets are looked up once per line. Every string of the
	 * line is masked by value before it is encoded (inside a JSON string a
	 * secret is escaped and can't be found afterwards), and the finished
	 * line once more.
	 *
	 * @since 1.7.0
	 *
	 * @param string   $level   ERROR or INFO.
	 * @param callable $body    Gets every secret to mask, returns the line's body on one line.
	 * @param string[] $secrets Extra values to mask.
	 *
	 * @return void
	 */
	private static function write( string $level, callable $body, array $secrets ): void {
		// Install-level line: with no known owner it goes to the install folder and is masked
		// with the install's own secrets, so no tenant data is read.
		$build = static function () use ( $level, $body, $secrets ): string {
			$all   = array_merge( Epicformbuilder_Services_Log_Masker::secrets(), $secrets );
			$entry = sprintf(
				'[ %s ] [ %s ] [ %s ]: %s',
				wp_date( 'Y-m-d H:i:s P' ),
				$level,
				'WP:' . get_bloginfo( 'version' ) . ' PHP:' . phpversion() . ' EFB:' . EPICFORMS_VERSION,
				$body( $all )
			);

			return (string) Epicformbuilder_Services_Log_Masker::mask_values( $entry, $all );
		};
		$entry = Epicformbuilder_Owner::known() ? $build() : (string) Epicformbuilder_Owner::run_as( '', $build );
		$entry = str_replace( [ "\r", "\n" ], ' ', $entry );

		// The folder is resolved on first use, per owner: it is dropped
		// whenever the current site changes, and nothing else re-creates it.
		error_log( $entry . "\n", 3, self::file_for( wp_date( 'Y-m-d' ) ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Writes to Epic Forms' own file.
	}

	/**
	 * Logs a message. Kept for older callers.
	 *
	 * An ERROR becomes error( 'epicforms_message', $message ), anything else
	 * a debug line.
	 *
	 * @since 1.0.0
	 *
	 * @param string $message The message to log.
	 * @param string $level   The log level. Default is 'info'.
	 *
	 * @return void
	 */
	public static function log( string $message, string $level = self::LEVEL_INFO ): void {
		if ( self::LEVEL_ERROR === $level ) {
			self::error( 'epicforms_message', $message );
			return;
		}

		self::debug( $message );
	}

	/**
	 * Logs a message with data. Kept for older callers.
	 *
	 * @since 1.0.0
	 *
	 * @param string $message The message to log.
	 * @param mixed  $data    The data to log.
	 * @param string $level   The log level. Default is 'info'.
	 *
	 * @return void
	 */
	public static function log_data( string $message, $data, string $level = self::LEVEL_INFO ): void {
		if ( self::LEVEL_ERROR === $level ) {
			self::error( 'epicforms_message', $message, [ 'data' => $data ] );
			return;
		}

		self::debug( $message, [ 'data' => $data ] );
	}

	/**
	 * Logs details of an HTTP API request and its response.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed  $response    The response from the HTTP API request.
	 * @param string $type        Constant 'response' value @see http_api_debug action.
	 * @param string $http_lib    The HTTP library used (e.g., 'wp_remote_get', 'wp_remote_post').
	 * @param array  $parsed_args The arguments passed to the HTTP request.
	 * @param string $url         The URL of the HTTP request.
	 *
	 * @return void
	 */
	public function log_http_api( $response, $type, $http_lib, $parsed_args, $url ): void {
		/*
		 * Only log requests made by Epic Forms Builder, which carry the header
		 * set by Epicformbuilder_Services_Http::args().
		 */
		if ( self::$writing || ! is_array( $parsed_args ) || ! isset( $parsed_args['headers'][ Epicformbuilder_Services_Http::HEADER ] ) ) {
			return;
		}

		self::guarded(
			static function () use ( $response, $parsed_args, $url ): void {
				$run = static function () use ( $response, $parsed_args, $url ): void {
					self::write_http( $response, $parsed_args, (string) $url );
				};

				// Cutting a body masks it with the site's secrets first: with no
				// known owner those are the install's own, as in write().
				if ( Epicformbuilder_Owner::known() ) {
					$run();
				} else {
					Epicformbuilder_Owner::run_as( '', $run );
				}
			}
		);
	}

	/**
	 * Writes the lines for one tagged request. Callers hold the guard.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed  $response    The response, or a WP_Error.
	 * @param array  $parsed_args The request arguments.
	 * @param string $url         The address.
	 *
	 * @return void
	 */
	private static function write_http( $response, array $parsed_args, string $url ): void {
		$secrets = isset( $parsed_args['epicforms_log_request_secrets'] ) && is_array( $parsed_args['epicforms_log_request_secrets'] )
			? $parsed_args['epicforms_log_request_secrets']
			: [];
		unset( $parsed_args['epicforms_log_request_secrets'] );

		$method = isset( $parsed_args['method'] ) ? (string) $parsed_args['method'] : 'GET';
		$host   = (string) wp_parse_url( $url, PHP_URL_HOST );
		$url    = Epicformbuilder_Services_Log_Masker::mask_url( $url );

		// Bodies are strings more often than not: mask them by name too.
		if ( isset( $parsed_args['body'] ) ) {
			$parsed_args['body'] = self::cap( Epicformbuilder_Services_Log_Masker::mask_body( $parsed_args['body'] ), $secrets );
		}

		self::write_debug(
			'HTTP request ' . $method . ' ' . $url,
			[ 'args' => $parsed_args ],
			$secrets
		);

		if ( is_wp_error( $response ) ) {
			self::write_error(
				'epicforms_http_failed',
				$response->get_error_message(),
				[
					'host'   => $host,
					'url'    => $url,
					'method' => $method,
				],
				$secrets
			);

			return;
		}

		$code    = (int) wp_remote_retrieve_response_code( $response );
		$headers = wp_remote_retrieve_headers( $response );
		$headers = is_object( $headers ) && method_exists( $headers, 'getAll' ) ? $headers->getAll() : (array) $headers;
		$body    = self::cap( Epicformbuilder_Services_Log_Masker::mask_body( wp_remote_retrieve_body( $response ) ), $secrets );

		if ( $code >= 400 ) {
			self::write_error(
				'epicforms_http_status',
				'HTTP ' . $code . ' ' . wp_remote_retrieve_response_message( $response ),
				[
					'host'    => $host,
					'url'     => $url,
					'method'  => $method,
					'status'  => $code,
					'body'    => $body,
					'headers' => $headers,
				],
				$secrets
			);

			return;
		}

		self::write_debug(
			'HTTP response ' . $code,
			[
				'host'    => $host,
				'status'  => $code,
				'body'    => $body,
				'headers' => $headers,
			],
			$secrets
		);
	}

	/**
	 * Cuts a logged body to MAX_BODY_BYTES, with a note of how much was cut.
	 *
	 * A body that is data (decoded JSON) and too long comes back as its JSON
	 * text, cut. Secrets are masked before the cut, so the cut never leaves
	 * part of one unmasked. The cut keeps whole UTF-8 characters. A body that
	 * isn't valid UTF-8 (a file, an image) is replaced by its size.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed    $body    The body, already masked by name.
	 * @param string[] $secrets Extra values to mask.
	 *
	 * @return mixed
	 */
	private static function cap( $body, array $secrets ) {
		// A file or other binary body is noise in a log, and may be a
		// visitor's upload: say how big it was instead.
		if ( is_string( $body ) && '' !== $body && ! wp_check_invalid_utf8( $body ) ) {
			return sprintf( '(%d bytes of binary data, not logged)', strlen( $body ) );
		}

		if ( is_string( $body ) ) {
			$text = $body;
		} elseif ( is_array( $body ) || is_object( $body ) ) {
			$text = self::encode( $body, '' );
		} else {
			return $body;
		}

		if ( strlen( $text ) <= self::MAX_BODY_BYTES ) {
			return $body;
		}

		$text = Epicformbuilder_Services_Log_Masker::mask_text( $text, $secrets );
		if ( function_exists( 'mb_strcut' ) ) {
			$cut = mb_strcut( $text, 0, self::MAX_BODY_BYTES, 'UTF-8' );
		} else {
			// Without mbstring: step back off any UTF-8 continuation byte.
			$end = self::MAX_BODY_BYTES;
			while ( $end > 0 && 0x80 === ( ord( $text[ $end ] ) & 0xC0 ) ) {
				--$end;
			}
			$cut = substr( $text, 0, $end );
		}

		return $cut . sprintf( '…(truncated %d bytes)', strlen( $text ) - strlen( $cut ) );
	}

	/**
	 * Builds a WP_Error that is not written to the log.
	 *
	 * For the reply to a request after the problem itself was logged with
	 * error(): an `epicforms` WP_Error is otherwise logged when it is created,
	 * and the Logs page would count the problem twice.
	 *
	 * @since 1.7.0
	 *
	 * @param string $code    Error code.
	 * @param string $message Error message.
	 * @param mixed  $data    Error data.
	 *
	 * @return WP_Error
	 */
	public static function quiet_error( string $code, string $message, $data = '' ): WP_Error {
		$was           = self::$writing;
		self::$writing = true;

		try {
			return new WP_Error( $code, $message, $data );
		} finally {
			self::$writing = $was;
		}
	}

	/**
	 * Logs details of a WP_Error instance.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $code     Error code.
	 * @param string   $message  Error message.
	 * @param mixed    $data     Error data.
	 * @param WP_Error $wp_error The WP_Error object.
	 *
	 * @return void
	 */
	public function log_wp_error( $code, $message, $data, WP_Error $wp_error ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- The hook passes it.
		if ( ! self::$writing && is_string( $code ) && 0 === strpos( $code, 'epicforms' ) ) {
			self::error( (string) $code, (string) $message, [ 'data' => $data ] );
		}
	}
}
