<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Service class for handling logging for the application.
 */
class Epicformbuilder_Services_Settings {

	/**
	 * Unix seconds until which Debug logging is on.
	 *
	 * @since 1.7.0
	 */
	public const SETTING_DEBUG_LOGGING_UNTIL = 'debug_logging_until';

	/**
	 * When enabled, uninstall.php removes every table, option, transient and
	 * uploaded file the plugin owns. Defaults to disabled so deleting the
	 * plugin never destroys form data unless the user asks for it.
	 */
	public const SETTING_DELETE_DATA_ON_UNINSTALL = 'delete_data_on_uninstall';

	/**
	 * Site-wide switch for the honeypot spam check (since 1.2.0). Absent
	 * means on: every form, existing ones included, has it by default.
	 */
	public const SETTING_HONEYPOT = 'honeypot';

	/**
	 * Holds the settings arrays, read on first use and kept per owner.
	 *
	 * @since 1.0.0
	 * @since 1.6.0 Keyed by owner ('' on an ordinary site).
	 * @var array<string, array>
	 */
	public static $settings = [];

	/**
	 * Holds the singleton instance of the settings service.
	 *
	 * @since 1.0.0
	 * @var Epicformbuilder_Services_Settings|null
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
	 * Creates the instance. It reads no settings: the owner may not be known
	 * yet when the plugin file loads, and get() reads them when asked.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private static function init(): void {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
	}

	/**
	 * Retrieves the singleton instance of the settings service.
	 *
	 * @since 1.0.0
	 *
	 * @return Epicformbuilder_Services_Settings The singleton instance.
	 */
	public static function get_instance(): Epicformbuilder_Services_Settings {
		if ( null === self::$instance ) {
			self::init();
		}

		return self::$instance;
	}

	/**
	 * Retrieves a specific setting value of the current owner. An owner that
	 * can't be told has no settings: the default comes back.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key     The setting key to retrieve.
	 * @param mixed  $default The default value to return if the setting is not found.
	 *
	 * @return mixed The setting value or the default value if not found.
	 */
	public static function get( $key, $default = null ) {
		try {
			$owner = Epicformbuilder_Owner::current();
		} catch ( Epicformbuilder_Owner_Unknown $e ) {
			return $default;
		}

		if ( ! isset( self::$settings[ $owner ] ) ) {
			$stored                   = Epicformbuilder_Owner_Settings::get( 'epicforms_settings', [] );
			self::$settings[ $owner ] = is_array( $stored ) ? $stored : [];
		}

		return self::$settings[ $owner ][ $key ] ?? $default;
	}

	/**
	 * Forgets the cached settings of every owner.
	 *
	 * The cache is static, so on multisite it would otherwise outlive a
	 * switch_to_blog() call and hand one site's settings to another.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function reset(): void {
		// The instance has to go as well: get_instance() only re-runs init()
		// when there is no instance, so clearing the settings alone would
		// leave them empty for the rest of the request.
		self::$instance = null;
		self::$settings = [];
	}
}
