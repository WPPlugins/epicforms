<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Epic Forms Builder plugin logs REST API endpoints
 *
 * @author Epic Solutions Limited
 * @version 1.0.0
 * @package Epic Forms Builder
 */

require_once __DIR__ . '/../includes/class-epicformbuilder-rest-admin-controller.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-log-problems.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-log-sorted.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-log-days.php';

/**
 * Epicformbuilder_REST_Admin_Logs_Controller class
 *
 * @since 1.0.0
 */
class Epicformbuilder_REST_Admin_Logs_Controller extends Epicformbuilder_REST_Admin_Controller {

	/**
	 * Registers the routes for the objects of the controller.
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
				// GET epicforms/v1.0.0/admin/log/problems.
				$routes['api.admin.log.problems'] = $this->namespace . '/log/problems';
				// POST epicforms/v1.0.0/admin/log/sorted.
				$routes['api.admin.log.sorted'] = $this->namespace . '/log/sorted';
				// GET epicforms/v1.0.0/admin/log/days.
				$routes['api.admin.log.days'] = $this->namespace . '/log/days';
				return $routes;
			}
		);

		$sorted_args = [
			'key'  => [
				'description' => esc_html__( 'The key of the problem to mark as sorted.', 'epicforms' ),
				'type'        => 'string',
				'required'    => true,
				'minLength'   => 1,
				'maxLength'   => Epicformbuilder_Services_Log_Problems::MAX_KEY_BYTES,
			],
			'last' => [
				'description' => esc_html__( 'Unix time of the newest entry of the problem that was seen.', 'epicforms' ),
				'type'        => 'integer',
				'required'    => true,
				'minimum'     => 1,
			],
		];

		$routes = [
			'/log/problems' => [ WP_REST_Server::READABLE, Epicformbuilder_Handlers_REST_API_Log_Problems::class, [] ],
			'/log/sorted'   => [ WP_REST_Server::CREATABLE, Epicformbuilder_Handlers_REST_API_Log_Sorted::class, $sorted_args ],
			'/log/days'     => [ WP_REST_Server::READABLE, Epicformbuilder_Handlers_REST_API_Log_Days::class, [] ],
		];

		foreach ( $routes as $path => [ $methods, $handler, $args ] ) {
			register_rest_route(
				$this->namespace,
				$path,
				[
					[
						'methods'             => $methods,
						'callback'            => [ $handler, 'callback' ],
						'schema'              => [ $handler, 'schema' ],
						'args'                => $args,
						'permission_callback' => [ self::class, 'can_manage' ],
					],
				]
			);
		}
	}
}
