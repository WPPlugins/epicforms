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

require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-submissions-recent.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-submission-get.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-form-submission-delete.php';


/**
 * Epicformbuilder_REST_Submissions_Controller class
 */
class Epicformbuilder_REST_Admin_Submissions_Controller extends Epicformbuilder_REST_Admin_Controller {

	public function register_routes() {
		/* adding route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				/**
				 * GET epicforms/v1.0.0/admin/submissions/recent
				 * GET epicforms/v1.0.0/admin/submissions/recent?limit=10
				 * GET epicforms/v1.0.0/admin/submissions/recent?start=0&limit=10
				 */
				$routes['api.admin.submissions.recent.get'] = $this->namespace . '/submissions/recent';

				/**
				 * GET epicforms/v1.0.0/admin/submissions/<submission>
				 */
				$routes['api.admin.submission.get'] = $this->namespace . '/submissions/{response}';

				/**
				 * DELETE epicforms/v1.0.0/admin/submissions/<submission>
				 */
				$routes['api.admin.submission.delete'] = $this->namespace . '/submissions/{submission}';

				return $routes;
			}
		);

		/**
		 * /wp-json/epicforms/v1.0.0/admin/submissions/recent
		 * /wp-json/epicforms/v1.0.0/admin/submissions/recent?limit=10
		 * /wp-json/epicforms/v1.0.0/admin/submissions/recent?start=0&limit=10
		 */
		register_rest_route(
			$this->namespace,
			'/submissions/recent',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Submissions_Recent::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Submissions_Recent::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
		);

		/**
		 * /wp-json/epicforms/v1.0.0/admin/submissions/<submission>
		 */
		register_rest_route(
			$this->namespace,
			'/submissions/(?P<submission>[\w\d-]+)',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Submission_Get::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Submission_Get::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
		);

		/**
		 * /wp-json/epicforms/v1.0.0/admin/submissions/<submission>
		 */
		register_rest_route(
			$this->namespace,
			'/submissions/(?P<submission>[\w\d-]+)',
			[
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Form_Submission_Delete::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Form_Submission_Delete::class, 'schema' ],
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
				],
			],
		);
	}
}
