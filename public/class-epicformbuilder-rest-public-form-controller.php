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
				 */
				$routes['api.public.form.get']               = $this->namespace . '/form/{form}';
				$routes['api.public.form.submission.create'] = $this->namespace . '/form/{form}/submission';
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
	}
}
