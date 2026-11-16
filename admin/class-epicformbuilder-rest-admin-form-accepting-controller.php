<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-accepting-get.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-accepting-update.php';

/**
 * The admin endpoint behind a form's "Accepting entries" switch.
 *
 * @since 1.3.0
 */
class Epicformbuilder_REST_Admin_Form_Accepting_Controller extends Epicformbuilder_REST_Admin_Controller {

	/**
	 * Registers the accepting entries route.
	 *
	 * @return void
	 */
	public function register_routes() {
		/* adding the route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				/**
				 * GET   epicforms/v1.0.0/admin/forms/{form}/accepting   api.admin.forms.accepting
				 * PUT   epicforms/v1.0.0/admin/forms/{form}/accepting   api.admin.forms.accepting
				 */
				$routes['api.admin.forms.accepting'] = $this->namespace . '/forms/{form}/accepting';
				return $routes;
			}
		);

		register_rest_route(
			$this->namespace,
			'/forms/(?P<form>[\w\d-]+)/accepting',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Accepting_Get::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Accepting_Get::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Accepting_Update::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Accepting_Update::class, 'schema' ],
					'args'                => [
						'accepting' => [
							'type'     => 'boolean',
							'required' => true,
						],
					],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			]
		);
	}
}
