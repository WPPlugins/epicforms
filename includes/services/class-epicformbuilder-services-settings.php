<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Service class for handling logging for the application.
 */
class Epicformbuilder_Services_Settings {

	public const SETTING_ENABLE_LOGGING = 'enable_logging';

	public const SETTING_FORMS_AND_RESPONSES_VIEW = 'forms_and_responses_view';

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
	 * Holds the settings array.
	 *
	 * @since 1.0.0
	 * @var array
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

		if ( empty( self::$settings ) ) {
			self::$settings = get_option( 'epicforms_settings', [] );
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
	 * Retrieves a specific setting value.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key     The setting key to retrieve.
	 * @param mixed  $default The default value to return if the setting is not found.
	 *
	 * @return mixed The setting value or the default value if not found.
	 */
	public static function get( $key, $default = null ) {
		return self::$settings[ $key ] ?? $default;
	}

	/**
	 * Forgets the cached settings.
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
