<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-ai-assistant.php';

/**
 * Handler for GET /epicforms/v1.0.0/admin/ai: the AI Assistant's providers
 * (`id`, `label`, `ready`, `note`, `link`), the default one, whether this
 * WordPress has the AI Client, and the components' editor rules.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_REST_API_AI_Status implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			return new WP_REST_Response( Epicformbuilder_Services_AI_Assistant::status() );
		} catch ( Throwable $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', __( 'The AI Assistant’s settings couldn’t be loaded because of an error on this site.', 'epicforms' ), [ 'status' => 500 ] );
		}
	}

	/**
	 * Returns the endpoint's JSON schema.
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}
}
