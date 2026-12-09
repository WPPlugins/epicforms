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

require_once __DIR__ . '/../includes/class-epicformbuilder-rest-public-controller.php';

require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-get.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-submission-create.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-captcha-verify.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-file-upload.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-file-remove.php';

/**
 * Epicformbuilder_REST_Public_Form_Controller class.
 */
class Epicformbuilder_REST_Public_Form_Controller extends Epicformbuilder_REST_Public_Controller {

	/**
	 * Registers the public form and submission routes.
	 */
	public function register_routes() {
		/* adding route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				/**
				 * GET  epicforms/v1.0.0/public/form/{form}           api.public.form.get
				 * POST epicforms/v1.0.0/public/form/{form}/submission api.public.form.submission.create
				 * POST epicforms/v1.0.0/public/form/{form}/captcha/verify api.public.captcha.verify
				 * POST epicforms/v1.0.0/public/form/{form}/field/{field}/upload api.public.form.file.upload
				 * POST epicforms/v1.0.0/public/form/{form}/field/{field}/remove api.public.form.file.remove
				 */
				$routes['api.public.form.get']               = $this->namespace . '/form/{form}';
				$routes['api.public.form.submission.create'] = $this->namespace . '/form/{form}/submission';
				$routes['api.public.captcha.verify']         = $this->namespace . '/form/{form}/captcha/verify';
				$routes['api.public.form.file.upload']       = $this->namespace . '/form/{form}/field/{field}/upload';
				$routes['api.public.form.file.remove']       = $this->namespace . '/form/{form}/field/{field}/remove';
				return $routes;
			}
		);

		// api.public.form.get: GET epicforms/v1.0.0/public/form/{form}.
		register_rest_route(
			$this->namespace,
			'/form/(?P<form>[\w\d-]+)',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Get::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Get::class, 'schema' ],
					// Public: serves a published form to visitors and issues its signed submission token.
					'permission_callback' => '__return_true',
				],
			]
		);

		// api.public.form.submission.create: POST epicforms/v1.0.0/public/form/{form}/submission.
		register_rest_route(
			$this->namespace,
			'/form/(?P<form>[\w\d-]+)/submission',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Submission_Create::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Submission_Create::class, 'schema' ],
					// Public: anonymous visitors submit published forms; the request is authorised in the callback by the signed per-form submission token and rate limited.
					'permission_callback' => '__return_true',
				],
			]
		);

		// api.public.captcha.verify: POST epicforms/v1.0.0/public/form/{form}/captcha/verify
		// (since 1.6.0; before, /captcha/verify named no form).
		register_rest_route(
			$this->namespace,
			'/form/(?P<form>[\w\d-]+)/captcha/verify',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Captcha_Verify::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Captcha_Verify::class, 'schema' ],
					// Public: visitors' browsers report their captcha token right before submitting; bound to the signed submission token and rate limited in the callback.
					'permission_callback' => '__return_true',
					'args'                => [
						'token' => [
							'type'     => 'string',
							'required' => false,
						],
					],
				],
			]
		);

		// api.public.form.file.upload: POST epicforms/v1.0.0/public/form/{form}/field/{field}/upload (since 1.2.0).
		register_rest_route(
			$this->namespace,
			'/form/(?P<form>[\w\d-]+)/field/(?P<field>[\w\d-]+)/upload',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_File_Upload::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_File_Upload::class, 'schema' ],
					// Public: visitors add files to a published form's File field; authorised in the callback by the signed submission token and rate limited.
					'permission_callback' => '__return_true',
				],
			]
		);

		// api.public.form.file.remove: POST epicforms/v1.0.0/public/form/{form}/field/{field}/remove (since 1.2.0).
		register_rest_route(
			$this->namespace,
			'/form/(?P<form>[\w\d-]+)/field/(?P<field>[\w\d-]+)/remove',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_File_Remove::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_File_Remove::class, 'schema' ],
					// Public: a visitor removes a file they uploaded; authorised by the signed submission token, scoped to its own session, rate limited.
					'permission_callback' => '__return_true',
				],
			]
		);
	}
}
