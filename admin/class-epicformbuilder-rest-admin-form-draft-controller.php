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

/* Actions. */
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-draft-get.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-draft-update.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-draft-publish.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-draft-clone.php';

/**
 * Epicformbuilder_REST_Form_Draft_Controller class.
 */
class Epicformbuilder_REST_Admin_Form_Draft_Controller extends Epicformbuilder_REST_Admin_Controller {

	public function register_routes() {
		/* adding route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				/**
				 * GET   epicforms/v1.0.0/admin/form/{form}/draft
				 * PATCH epicforms/v1.0.0/admin/form/{form}/draft
				 * POST  epicforms/v1.0.0/admin/form/{form}/draft/publish
				 * POST  epicforms/v1.0.0/admin/form/{form}/draft/clone
				 */
				$routes['api.admin.form.draft.get']     = $this->namespace . '/form/{form}/draft';
				$routes['api.admin.form.draft.update']  = $this->namespace . '/form/{form}/draft';
				$routes['api.admin.form.draft.publish'] = $this->namespace . '/form/{form}/draft/publish';
				$routes['api.admin.form.draft.clone']   = $this->namespace . '/form/{form}/draft/clone';
				return $routes;
			}
		);

		// GET api.admin.form.draft.get
		register_rest_route(
			$this->namespace,
			'/form/(?P<form>[\w\d-]+)/draft',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Draft_Get::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Draft_Get::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);

		// PATCH api.admin.form.draft.update
		register_rest_route(
			$this->namespace,
			'/form/(?P<form>[\w\d-]+)/draft',
			[
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Draft_Update::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Draft_Update::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
		);

		// POST api.admin.form.draft.publish
		register_rest_route(
			$this->namespace,
			'/form/(?P<form>[\w\d-]+)/draft/publish',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Draft_Publish::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Draft_Publish::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
		);

		// POST api.admin.form.draft.clone
		register_rest_route(
			$this->namespace,
			'/form/(?P<form>[\w\d-]+)/draft/clone',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Draft_Clone::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Draft_Clone::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
		);
	}
}
