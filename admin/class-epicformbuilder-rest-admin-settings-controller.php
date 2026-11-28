<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Epic Forms Builder plugin settings REST API endpoints
 *
 * @author Epic Solutions Limited
 * @version 1.0.0
 * @package Epic Forms Builder
 */

require_once __DIR__ . '/../includes/class-epicformbuilder-rest-admin-controller.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-settings-get.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-settings-update.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-spam-check-update.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-captcha-alert-dismiss.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-action-alert-dismiss.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-alert-test.php';

/**
 * Epicformbuilder_REST_Admin_Settings_Controller class
 */
class Epicformbuilder_REST_Admin_Settings_Controller extends Epicformbuilder_REST_Admin_Controller {

	/**
	 * Register the routes for settings.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_routes() {
		/* adding route into routes config to pass to the frontend application */
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				// GET epicforms/v1.0.0/admin/settings.
				$routes['api.admin.settings.get'] = $this->namespace . '/settings';
				// PATCH epicforms/v1.0.0/admin/settings.
				$routes['api.admin.settings.update'] = $this->namespace . '/settings';
				// POST epicforms/v1.0.0/admin/settings/spam-check.
				$routes['api.admin.settings.spamCheck'] = $this->namespace . '/settings/spam-check';
				// POST epicforms/v1.0.0/admin/captcha-alert/dismiss.
				$routes['api.admin.captcha-alert.dismiss'] = $this->namespace . '/captcha-alert/dismiss';
				// POST epicforms/v1.0.0/admin/action-failures/dismiss.
				$routes['api.admin.action-failures.dismiss'] = $this->namespace . '/action-failures/dismiss';
				// POST epicforms/v1.0.0/admin/alerts/test.
				$routes['api.admin.alerts.test'] = $this->namespace . '/alerts/test';
				return $routes;
			}
		);

		// api.admin.settings.get: GET epicforms/v1.0.0/admin/settings.
		register_rest_route(
			$this->namespace,
			'/settings',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Settings_Get::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Settings_Get::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			]
		);

		// api.admin.settings.update: PATCH epicforms/v1.0.0/admin/settings.
		register_rest_route(
			$this->namespace,
			'/settings',
			[
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Settings_Update::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Settings_Update::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			]
		);

		// api.admin.settings.spamCheck: POST epicforms/v1.0.0/admin/settings/spam-check.
		register_rest_route(
			$this->namespace,
			'/settings/spam-check',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Spam_Check_Update::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Spam_Check_Update::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			]
		);

		// api.admin.captcha-alert.dismiss: POST epicforms/v1.0.0/admin/captcha-alert/dismiss.
		register_rest_route(
			$this->namespace,
			'/captcha-alert/dismiss',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Captcha_Alert_Dismiss::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Captcha_Alert_Dismiss::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			]
		);

		// api.admin.action-failures.dismiss: POST epicforms/v1.0.0/admin/action-failures/dismiss.
		register_rest_route(
			$this->namespace,
			'/action-failures/dismiss',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Action_Alert_Dismiss::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Action_Alert_Dismiss::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			]
		);

		// api.admin.alerts.test: POST epicforms/v1.0.0/admin/alerts/test.
		register_rest_route(
			$this->namespace,
			'/alerts/test',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_Alert_Test::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_Alert_Test::class, 'schema' ],
					'permission_callback' => [ self::class, 'can_manage' ],
				],
			]
		);
	}
}
