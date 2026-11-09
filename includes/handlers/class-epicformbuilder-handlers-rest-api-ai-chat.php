<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-ai-assistant.php';

/**
 * Handler for POST /epicforms/v1.0.0/admin/ai/chat: one AI Assistant turn.
 *
 * Body: `{ messages: [{ role, content }], form, provider? }`, where `form`
 * is the form as the editor holds it (it may not be saved yet). The prompt
 * and the form go to the AI service the owner chose; nothing is stored.
 *
 * Answer: `{ type: text|form|update, message, form, operations, warnings,
 * provider }`, checked against the AI catalog; the editor builds and applies
 * it. Errors carry a message for the administrator.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_REST_API_AI_Chat implements Epicformbuilder_REST_API_Handler {

	/**
	 * Largest request body accepted, in bytes.
	 */
	const MAX_BODY = 512000;

	/**
	 * Callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		if ( strlen( (string) $request->get_body() ) > self::MAX_BODY ) {
			return new WP_Error( 'epicforms_ai_too_large', __( 'This conversation is too long. Start a new chat to keep going.', 'epicforms' ), [ 'status' => 413 ] );
		}

		try {
			$params   = $request->get_json_params();
			$params   = is_array( $params ) ? $params : [];
			$form     = is_array( $params['form'] ?? null ) ? $params['form'] : null;
			$provider = is_string( $params['provider'] ?? null ) ? sanitize_key( $params['provider'] ) : '';
			$reply    = Epicformbuilder_Services_AI_Assistant::chat( $params['messages'] ?? null, $form, $provider );

			return is_wp_error( $reply ) ? $reply : new WP_REST_Response( $reply );
		} catch ( Throwable $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', __( 'The AI Assistant couldn’t answer because of an error on this site.', 'epicforms' ), [ 'status' => 500 ] );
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
