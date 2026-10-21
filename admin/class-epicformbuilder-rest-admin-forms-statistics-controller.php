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

require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-statistics.php';

/**
 * Epicformbuilder_REST_Forms_Controller class
 */
class Epicformbuilder_REST_Admin_Forms_Statistics_Controller extends Epicformbuilder_REST_Admin_Controller {

	public function register_routes() {
		/* adding route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				// GET epicforms/v1.0.0/admin/forms.
				$routes['api.admin.forms.statistics'] = $this->namespace . '/forms/{form}/statistics/{start}/{end}';
				return $routes;
			}
		);

		// api.admin.forms.statistics GET epicforms/v1.0.0/admin/forms/{form}/statistics/{start}/{end}.
		register_rest_route(
			$this->namespace,
			'/forms/(?P<form>[\w\d-]+)/statistics/(?P<start>[\d-]+)/(?P<end>[\d-]+)',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Statistics::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Statistics::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
			true
		);
	}
}
