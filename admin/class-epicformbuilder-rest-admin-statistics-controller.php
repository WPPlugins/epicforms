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

require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-statistics-recent.php';

/**
 * Epicformbuilder_REST_Statistics_Controller class
 */
class Epicformbuilder_REST_Admin_Statistics_Controller extends Epicformbuilder_REST_Admin_Controller {

	public function register_routes() {
		/* adding route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				// GET epicforms/v1.0.0/admin/statistics/recent.
				$routes['api.admin.statistics.recent.get'] = $this->namespace . '/statistics/recent';
				return $routes;
			}
		);

		register_rest_route(
			$this->namespace,
			'/statistics/recent',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Statistics_Recent::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Statistics_Recent::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
			true
		);
	}
}
