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
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-submission-mark-spam.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-submission-not-spam.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-spam-get.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-spam-count.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-spam-delete.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-submission-action-resend.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-submissions-summary.php';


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
				 * GET epicforms/v1.0.0/admin/submissions/summary (since 1.7.0)
				 */
				$routes['api.admin.submissions.summary'] = $this->namespace . '/submissions/summary';

				/**
				 * GET epicforms/v1.0.0/admin/submissions/<submission>
				 */
				$routes['api.admin.submission.get'] = $this->namespace . '/submissions/{response}';

				/**
				 * DELETE epicforms/v1.0.0/admin/submissions/<submission>
				 */
				$routes['api.admin.submission.delete'] = $this->namespace . '/submissions/{submission}';

				/**
				 * POST epicforms/v1.0.0/admin/submissions/<submission>/spam
				 * POST epicforms/v1.0.0/admin/submissions/<submission>/not-spam
				 */
				$routes['api.admin.submission.spam']     = $this->namespace . '/submissions/{submission}/spam';
				$routes['api.admin.submission.not-spam'] = $this->namespace . '/submissions/{submission}/not-spam';

				/**
				 * GET epicforms/v1.0.0/admin/spam?form=<form>&start=0&limit=10
				 * GET epicforms/v1.0.0/admin/spam/count?form=<form>
				 * DELETE epicforms/v1.0.0/admin/spam?form=<form>
				 */
				$routes['api.admin.spam.get']    = $this->namespace . '/spam';
				$routes['api.admin.spam.count']  = $this->namespace . '/spam/count';
				$routes['api.admin.spam.delete'] = $this->namespace . '/spam';

				/**
				 * POST epicforms/v1.0.0/admin/submissions/<submission>/actions/<action>/resend
				 */
				$routes['api.admin.submission.action.resend'] = $this->namespace . '/submissions/{submission}/actions/{action}/resend';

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
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			],
		);

		/**
		 * /wp-json/epicforms/v1.0.0/admin/submissions/summary (since 1.7.0)
		 */
		register_rest_route(
			$this->namespace,
			'/submissions/summary',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Submissions_Summary::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Submissions_Summary::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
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
					'permission_callback' => [ self::class, 'can_manage' ],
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
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			],
		);

		$admin_only = [ self::class, 'can_manage' ];

		/**
		 * /wp-json/epicforms/v1.0.0/admin/submissions/<submission>/spam
		 */
		register_rest_route(
			$this->namespace,
			'/submissions/(?P<submission>[\w\d-]+)/spam',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Submission_Mark_Spam::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Submission_Mark_Spam::class, 'schema' ],
					'permission_callback' => $admin_only,
				],
			],
		);

		/**
		 * /wp-json/epicforms/v1.0.0/admin/submissions/<submission>/not-spam
		 */
		register_rest_route(
			$this->namespace,
			'/submissions/(?P<submission>[\w\d-]+)/not-spam',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Submission_Not_Spam::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Submission_Not_Spam::class, 'schema' ],
					'permission_callback' => $admin_only,
				],
			],
		);

		/**
		 * /wp-json/epicforms/v1.0.0/admin/spam
		 */
		register_rest_route(
			$this->namespace,
			'/spam',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Spam_Get::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Spam_Get::class, 'schema' ],
					'permission_callback' => $admin_only,
				],
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Spam_Delete::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Spam_Delete::class, 'schema' ],
					'permission_callback' => $admin_only,
				],
			],
		);

		/**
		 * /wp-json/epicforms/v1.0.0/admin/submissions/<submission>/actions/<action>/resend
		 */
		register_rest_route(
			$this->namespace,
			'/submissions/(?P<submission>[\w\d-]+)/actions/(?P<action>[\w\d-]+)/resend',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Submission_Action_Resend::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Submission_Action_Resend::class, 'schema' ],
					'permission_callback' => $admin_only,
				],
			],
		);

		/**
		 * /wp-json/epicforms/v1.0.0/admin/spam/count
		 */
		register_rest_route(
			$this->namespace,
			'/spam/count',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Spam_Count::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Spam_Count::class, 'schema' ],
					'permission_callback' => $admin_only,
				],
			],
		);
	}
}
