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
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-log-files.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-log-file-chunk.php';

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
				// GET epicforms/v1.0.0/admin/log/files.
				$routes['api.admin.log.files'] = $this->namespace . '/log/files';
				// GET epicforms/v1.0.0/admin/log/file/chunk.
				$routes['api.admin.log.file.chunk'] = $this->namespace . '/log/file/chunk';
				return $routes;
			}
		);

		// api.admin.log.files: GET epicforms/v1.0.0/admin/log/files.
		register_rest_route(
			$this->namespace,
			'/log/files',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Log_Files::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Log_Files::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);

		// api.admin.log.file.chunk: GET epicforms/v1.0.0/admin/log/file/chunk.
		register_rest_route(
			$this->namespace,
			'/log/file/chunk',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Log_File_Chunk::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Log_File_Chunk::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);
	}
}
