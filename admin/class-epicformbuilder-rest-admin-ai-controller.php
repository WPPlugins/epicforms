<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Epic Forms Builder AI Assistant REST API endpoints
 *
 * @author Epic Solutions Limited
 * @package Epic Forms Builder
 */

require_once __DIR__ . '/../includes/class-epicformbuilder-rest-admin-controller.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-ai-status.php';
require_once __DIR__ . '/../includes/handlers/class-epicformbuilder-handlers-rest-api-ai-chat.php';

/**
 * Epicformbuilder_REST_Admin_AI_Controller class
 *
 * @since 1.2.0
 */
class Epicformbuilder_REST_Admin_AI_Controller extends Epicformbuilder_REST_Admin_Controller {

	/**
	 * Register the routes of the form editor's AI Assistant.
	 *
	 * @return void
	 */
	public function register_routes() {
		add_filter(
			'epicforms_routes',
			function ( $routes ) {
				// GET epicforms/v1.0.0/admin/ai.
				$routes['api.admin.ai.status'] = $this->namespace . '/ai';
				// POST epicforms/v1.0.0/admin/ai/chat.
				$routes['api.admin.ai.chat'] = $this->namespace . '/ai/chat';
				return $routes;
			}
		);

		// Managers only, and not while an add-on has the AI Assistant off.
		$can = static function () {
			if ( ! self::can_manage() ) {
				return false;
			}
			return Epicformbuilder_Services_Admin_Features::enabled( 'aiAssistant' )
				? true
				: Epicformbuilder_Services_Admin_Features::refusal();
		};

		register_rest_route(
			$this->namespace,
			'/ai',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_AI_Status::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_AI_Status::class, 'schema' ],
					'permission_callback' => $can,
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/ai/chat',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ Epicformbuilder_Handlers_REST_API_AI_Chat::class, 'callback' ],
					'schema'              => [ Epicformbuilder_Handlers_REST_API_AI_Chat::class, 'schema' ],
					'permission_callback' => $can,
				],
			]
		);
	}
}
