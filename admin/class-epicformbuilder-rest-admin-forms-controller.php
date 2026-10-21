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

require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-forms-get.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-forms-list-published.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-get-last-revision.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-get-published-number.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-create.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-delete.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-change-name.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-exports-get.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-submissions-get.php';

/**
 * Epicformbuilder_REST_Form_Controller class.
 */
class Epicformbuilder_REST_Admin_Forms_Controller extends Epicformbuilder_REST_Admin_Controller {

	public function register_routes() {
		/* adding a route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				/**
				 * GET      epicforms/v1.0.0/admin/forms                    api.admin.forms
				 * GET      epicforms/v1.0.0/admin/forms/published          api.admin.forms.published
				 * GET      epicforms/v1.0.0/admin/forms/{form}             api.admin.forms.get
				 * POST     epicforms/v1.0.0/admin/forms/create             api.admin.forms.create
				 * PATCH    epicforms/v1.0.0/admin/forms/{form}/part/name   api.admin.forms.name
				 * DELETE   epicforms/v1.0.0/admin/forms/{form}             api.admin.forms.delete
				 * GET      epicforms/v1.0.0/admin/forms/published/number   api.admin.forms.published-number
				 * GET      epicforms/v1.0.0/admin/forms/{form}/submissions api.admin.forms.submissions
				 * GET      epicforms/v1.0.0/admin/forms/{form}/exports     api.admin.forms.exports
				 */
				$routes['api.admin.forms']           = $this->namespace . '/forms';
				$routes['api.admin.forms.published'] = $this->namespace . '/forms/published';
				$routes['api.admin.forms.get']       = $this->namespace . '/forms/{form}';
				$routes['api.admin.forms.create']    = $this->namespace . '/forms/create';
				$routes['api.admin.forms.delete']    = $this->namespace . '/forms/{form}';

				$routes['api.admin.forms.published-number'] = $this->namespace . '/forms/published-number';
				$routes['api.admin.forms.name']             = $this->namespace . '/forms/{form}/name';

				// @todo: move to form export controller instead.
				$routes['api.admin.forms.exports']     = $this->namespace . '/forms/{form}/exports';
				$routes['api.admin.forms.submissions'] = $this->namespace . '/forms/{form}/submissions';
				return $routes;
			}
		);

		// api.admin.forms: GET epicforms/v1.0.0/admin/forms.
		register_rest_route(
			$this->namespace,
			'/forms',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Forms_Get::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Forms_Get::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);

		// api.admin.forms.published: GET epicforms/v1.0.0/admin/forms/published.
		register_rest_route(
			$this->namespace,
			'/forms/published',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Forms_List_Published::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Forms_List_Published::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);

		// api.admin.forms.published-number GET epicforms/v1.0.0/admin/forms/published-number.
		register_rest_route(
			$this->namespace,
			'/forms/published-number',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Get_Published_Number::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Get_Published_Number::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);

		// api.admin.forms.create POST epicforms/v1.0.0/admin/forms/create.
		register_rest_route(
			$this->namespace,
			'/forms/create',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Create::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Create::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);

		// api.admin.form.update.part.name PATCH epicforms/v1.0.0/admin/forms/{form}/name.
		register_rest_route(
			$this->namespace,
			'/forms/(?P<form>[\w\d-]+)/name',
			[
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Change_Name::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Change_Name::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
		);

		// api.admin.forms.responses GET epicforms/v1.0.0/admin/forms/{form}/exports.
		register_rest_route(
			$this->namespace,
			'/forms/(?P<form>[\w\d-]+)/exports',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Exports_Get::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Exports_Get::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
		);

		// api.admin.forms.responses PATCH epicforms/v1.0.0/admin/forms/{form}/submissions.
		register_rest_route(
			$this->namespace,
			'/forms/(?P<form>[\w\d-]+)/submissions',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Submissions_Get::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Submissions_Get::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
		);

		// api.admin.forms.get: GET epicforms/v1.0.0/admin/forms/{form}.
		register_rest_route(
			$this->namespace,
			'/forms/(?P<form>[\w\d-]+)',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Get_Last_Revision::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Get_Last_Revision::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);

		// api.admin.forms.delete DELETE epicforms/v1.0.0/admin/forms/{form}.
		register_rest_route(
			$this->namespace,
			'/forms/(?P<form>[\w\d-]+)',
			[
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Delete::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Delete::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			]
		);
	}
}
