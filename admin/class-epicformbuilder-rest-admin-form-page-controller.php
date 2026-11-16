<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-page-get.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-page-enable.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-page-update.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-page-disable.php';

/**
 * The admin endpoints behind a form's standalone page.
 *
 * @since 1.3.0
 */
class Epicformbuilder_REST_Admin_Form_Page_Controller extends Epicformbuilder_REST_Admin_Controller {

	/**
	 * Registers the form page routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		/* adding the routes into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				/**
				 * GET      epicforms/v1.0.0/admin/forms/{form}/page   api.admin.forms.page.get
				 * POST     epicforms/v1.0.0/admin/forms/{form}/page   api.admin.forms.page.enable
				 * PATCH    epicforms/v1.0.0/admin/forms/{form}/page   api.admin.forms.page.update
				 * DELETE   epicforms/v1.0.0/admin/forms/{form}/page   api.admin.forms.page.disable
				 */
				$routes['api.admin.forms.page.get']     = $this->namespace . '/forms/{form}/page';
				$routes['api.admin.forms.page.enable']  = $this->namespace . '/forms/{form}/page';
				$routes['api.admin.forms.page.update']  = $this->namespace . '/forms/{form}/page';
				$routes['api.admin.forms.page.disable'] = $this->namespace . '/forms/{form}/page';
				return $routes;
			}
		);

		register_rest_route(
			$this->namespace,
			'/forms/(?P<form>[\w\d-]+)/page',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Page_Get::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Page_Get::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Page_Enable::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Page_Enable::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Page_Update::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Page_Update::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Page_Disable::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Page_Disable::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			]
		);
	}
}
