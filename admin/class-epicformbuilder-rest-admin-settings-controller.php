<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Epic Forms Builder plugin settings REST API endpoints
 *
 * @author Epic Solutions Limited
 * @version 1.0.0
 * @package Epic Forms Builder
 */

require_once __DIR__ . '/../includes/class-epicformbuilder-rest-admin-controller.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-settings-get.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-settings-update.php';

/**
 * Epicformbuilder_REST_Admin_Settings_Controller class
 */
class Epicformbuilder_REST_Admin_Settings_Controller extends Epicformbuilder_REST_Admin_Controller {

	/**
	 * Register the routes for settings.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_routes() {
		/* adding route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				// GET epicforms/v1.0.0/admin/settings.
				$routes['api.admin.settings.get'] = $this->namespace . '/settings';
				// PATCH epicforms/v1.0.0/admin/settings.
				$routes['api.admin.settings.update'] = $this->namespace . '/settings';
				return $routes;
			}
		);

		// api.admin.settings.get: GET epicforms/v1.0.0/admin/settings.
		register_rest_route(
			$this->namespace,
			'/settings',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Settings_Get::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Settings_Get::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);

		// api.admin.settings.update: PATCH epicforms/v1.0.0/admin/settings.
		register_rest_route(
			$this->namespace,
			'/settings',
			[
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Settings_Update::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Settings_Update::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);
	}
}
