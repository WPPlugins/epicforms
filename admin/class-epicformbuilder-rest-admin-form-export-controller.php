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

require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-export-realtime.php';

/**
 * Epicformbuilder_REST_Admin_Form_Export_Controller class
 */
class Epicformbuilder_REST_Admin_Form_Export_Controller extends Epicformbuilder_REST_Admin_Controller {

	public function register_routes() {
		/* adding route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				// POST epicforms/v1.0.0/admin/form/{form}/export/realtime/csv/{start}/{end}.
				$routes['api.admin.form.export.realtime'] = $this->namespace . '/form/{form}/export/realtime/csv/{start}/{end}';
				return $routes;
			}
		);

		// api.admin.form.export.realtime POST epicforms/v1.0.0/admin/form/{form}/export/realtime/csv/{start}/{end}.
		register_rest_route(
			$this->namespace,
			'/form/(?P<form>[\w\d-]+)/export/realtime/csv/(?P<start>[\d-]+)/(?P<end>[\d-]+)',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Export_Realtime::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Export_Realtime::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
			true
		);
	}
}
