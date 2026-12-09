<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Service class for handling logging for the application.
 */
class Epicformbuilder_Services_Logger {

	public const LEVEL_INFO  = 'info';

	public const LEVEL_ERROR = 'error';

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
	 * Whether logging is switched on for whoever is logging.
	 *
	 * With a current owner that is the owner's own setting. With none (the
	 * owner can't be told, or inside across_owners(), where maintenance jobs
	 * run) it is the setting of the site itself, owner '', which is also where
	 * directory() writes: the install folder. On an ordinary site that is the
	 * setting it always was.
	 *
	 * @since 1.6.0
	 *
	 * @return bool
	 */
	private static function enabled(): bool {
		$read = static function () {
			return (bool) Epicformbuilder_Services_Settings::get_instance()->get(
				Epicformbuilder_Services_Settings::SETTING_ENABLE_LOGGING,
				false
			);
		};

		if ( Epicformbuilder_Owner::known() ) {
			return $read();
		}

		return (bool) Epicformbuilder_Owner::run_as( '', $read );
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
	}

	/**
	 * Logs a message to the error log if debug mode is enabled.
	 *
	 * @since 1.0.0
	 *
	 * @param string $message The message to log.
	 * @param string $level   The log level (info, warning, error). Default is 'info'.
	 *
	 * @return void
	 */
	public static function log( string $message, string $level = self::LEVEL_INFO ): void {
		try {
			if ( ! self::enabled() ) {
				return;
			}

			$time  = wp_date( 'Y-m-d H:i:s P' );
			$entry = sprintf(
				"[ %s ] [ %s ] [ %s ]: %s\n",
				$time,
				strtoupper( $level ),
				'WP:' . get_bloginfo( 'version' ) . ' PHP:' . phpversion() . ' EFB:' . EPICFORMS_VERSION,
				$message
			);

			// The folder is resolved on first use, per owner: it is dropped
			// whenever the current site changes, and nothing else re-creates
			// it. Doing this after the check above also keeps a disabled
			// logger off the filesystem entirely.
			error_log( $entry, 3, self::directory() . '/' . wp_date( 'Y-m-d' ) . '.log' );
		} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Logging must never be the thing that fails.
			return;
		}
	}

	/**
	 * Logs a message along with associated data to the error log if debug mode is enabled.
	 *
	 * @since 1.0.0
	 *
	 * @param string $message The message to log.
	 * @param mixed  $data    The data to log (will be JSON encoded).
	 * @param string $level   The log level (info, warning, error). Default is 'info'.
	 *
	 * @return void
	 */
	public static function log_data( string $message, $data, string $level = self::LEVEL_INFO ): void {
		self::log( $message . ' ' . json_encode( $data, JSON_PRETTY_PRINT ), $level );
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
		 * Only log requests made by Epic Forms Builder.
		 * This is identified by the presence of the custom header 'X-Epic-Forms-Request'.
		 */
		if ( ! isset( $parsed_args['headers']['X-Epic-Forms-Request'] ) ) {
			return;
		}

		self::log_data(
			"HTTP API Request [ {$url} ]",
			$parsed_args
		);

		if ( is_wp_error( $response ) ) {
			self::log(
				'HTTP API Request Error: ' . $response->get_error_message(),
				self::LEVEL_ERROR
			);
		} else {
			self::log_data(
				'HTTP API Response:',
				[
					'code'    => wp_remote_retrieve_response_code( $response ),
					'message' => wp_remote_retrieve_response_message( $response ),
					'body'    => wp_remote_retrieve_body( $response ),
					'headers' => wp_remote_retrieve_headers( $response ),
				]
			);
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
	public function log_wp_error( $code, $message, $data, WP_Error $wp_error ): void {
		if ( 0 === strpos( $code, 'epicforms' ) ) {
			self::log_data(
				'WP_Error Logged:',
				[
					'code'    => $code,
					'message' => $message,
					'data'    => $data,
					'errors'  => $wp_error->errors,
				],
				self::LEVEL_ERROR
			);
		}
	}
}
