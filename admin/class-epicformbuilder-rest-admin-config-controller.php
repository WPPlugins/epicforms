<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Epic Forms Builder plugin config REST API endpoints
 *
 * @author Epic Solutions Limited
 * @version 1.0.0
 * @package Epic Forms Builder
 */

require_once __DIR__ . '/../includes/class-epicformbuilder-rest-admin-controller.php';

/* Actions */
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-admin-config.php';

/**
 * Epicformbuilder_REST_Admin_Config_Controller class
 */
class Epicformbuilder_REST_Admin_Config_Controller extends Epicformbuilder_REST_Admin_Controller {

	public function register_routes() {
		/* adding route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				// GET epicforms/v1.0.0/admin/config.
				$routes['api.admin.config.get'] = $this->namespace . '/config';
				return $routes;
			}
		);

		// api.admin.config.get: GET epicforms/v1.0.0/admin/config.
		register_rest_route(
			$this->namespace,
			'/config',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Admin_Config::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Admin_Config::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);
	}
}
