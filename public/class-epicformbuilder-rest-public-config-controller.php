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

require_once __DIR__ . '/../includes/class-epicformbuilder-rest-public-controller.php';

/* Actions */
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-public-config.php';

/**
 * Epicformbuilder_REST_Public_Config_Controller class
 */
class Epicformbuilder_REST_Public_Config_Controller extends Epicformbuilder_REST_Public_Controller {

	public function register_routes() {
		/* adding route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				// GET epicforms/v1.0.0/public/config.
				$routes['api.public.config.get'] = $this->namespace . '/config';
				return $routes;
			}
		);

		// api.config.get: GET epicforms/v1.0.0/public/config.
		register_rest_route(
			$this->namespace,
			'/config',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Public_Config::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Public_Config::class, 'schema' ],
					// Public: returns only route names and flags needed to render published forms.
					'permission_callback' => '__return_true',
				],
			],
		);
	}
}
