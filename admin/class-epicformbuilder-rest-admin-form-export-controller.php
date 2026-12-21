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
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-export-delete.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-count.php';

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
				// DELETE epicforms/v1.0.0/admin/forms/{form}/exports/{export} (since 1.7.0).
				$routes['api.admin.form.export.delete'] = $this->namespace . '/forms/{form}/exports/{export}';
				// GET epicforms/v1.0.0/admin/forms/{form}/count/{start}/{end} (since 1.7.0).
				$routes['api.admin.form.count'] = $this->namespace . '/forms/{form}/count/{start}/{end}';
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
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			],
			true
		);

		// api.admin.form.export.delete DELETE epicforms/v1.0.0/admin/forms/{form}/exports/{export} (since 1.7.0).
		register_rest_route(
			$this->namespace,
			'/forms/(?P<form>[\w\d-]+)/exports/(?P<export>[\w\d-]+)',
			[
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Export_Delete::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Export_Delete::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			]
		);

		// api.admin.form.count GET epicforms/v1.0.0/admin/forms/{form}/count/{start}/{end} (since 1.7.0).
		register_rest_route(
			$this->namespace,
			'/forms/(?P<form>[\w\d-]+)/count/(?P<start>[\d-]+)/(?P<end>[\d-]+)',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Count::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Count::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			]
		);
	}
}
