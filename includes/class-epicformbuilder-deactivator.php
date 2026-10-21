<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fired during plugin deactivation
 *
 * @link       https://epicformbuilder.com
 * @since      1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes
 * @author     Epic Solitions Ltd <support@epicformbuilder.com>
 */
class Epicformbuilder_Deactivator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 *
	 * @since    1.0.0
	 */
	public static function deactivate() {
		require_once __DIR__ . '/class-epicformbuilder-cron.php';

		Epicformbuilder_Cron::unschedule();
	}
}
