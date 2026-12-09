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

	/**
	 * Registers the public config route.
	 *
	 * @since 1.0.0
	 * @since 1.6.0 Owner-optional, with an optional `form` query argument.
	 */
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
					// Since 1.6.0: answers an unknown owner with the install-wide parts.
					'epicforms_owner'     => 'optional',
					'args'                => [
						// Since 1.6.0: the form the page shows, so an owner provider can tell whose page it is.
						'form' => [
							'type'     => 'string',
							'required' => false,
						],
					],
				],
			],
		);
	}
}
