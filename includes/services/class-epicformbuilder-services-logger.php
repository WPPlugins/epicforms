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
	 * Path to the log file (including file name).
	 *
	 * @var string The path to the log file.
	 */
	private static $log_file;

	/**
	 * Directory where log files are stored.
	 *
	 * @var string The directory path for log files.
	 */
	public static $log_dir;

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
	 * Initializes the logger by setting up the log file path.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private static function init(): void {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		$time       = wp_date( 'Y-m-d' );
		$upload_dir = wp_upload_dir();
		$log_dir    = $upload_dir['basedir'] . '/epicforms/logs/';
		if ( ! file_exists( $log_dir ) ) {
			wp_mkdir_p( $log_dir );
		}
		self::$log_dir  = $log_dir;
		self::$log_file = $log_dir . "/{$time}.log";
	}

	/**
	 * Retrieves the singleton instance of the logger.
	 *
	 * @since 1.0.0
	 *
	 * @return Epicformbuilder_Services_Logger The singleton instance of the logger.
	 */
	public static function get_instance(): Epicformbuilder_Services_Logger {
		if ( null === self::$instance ) {
			self::init();
		}

		return self::$instance;
	}

	/**
	 * Forgets the resolved log directory and file.
	 *
	 * Both are static and point inside the uploads directory of whichever site
	 * was current when the logger first ran, so on multisite they have to be
	 * dropped whenever the current site changes.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$instance = null;
		self::$log_dir  = null;
		self::$log_file = null;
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
		$is_logging_enabled = Epicformbuilder_Services_Settings::get_instance()->get(
			Epicformbuilder_Services_Settings::SETTING_ENABLE_LOGGING,
			false
		);

		if ( ! $is_logging_enabled ) {
			return;
		}

		// Resolve the log file lazily: it is dropped whenever the current site
		// changes, and nothing else re-creates it. Doing this after the check
		// above also keeps a disabled logger off the filesystem entirely.
		self::get_instance();

		$time  = wp_date( 'Y-m-d H:i:s P' );
		$entry = sprintf(
			"[ %s ] [ %s ] [ %s ]: %s\n",
			$time,
			strtoupper( $level ),
			'WP:' . get_bloginfo( 'version' ) . ' PHP:' . phpversion() . ' EFB:' . EPICFORMS_VERSION,
			$message
		);

		error_log( $entry, 3, self::$log_file );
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
