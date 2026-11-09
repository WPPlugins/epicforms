<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-alerts.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-action-log.php';

/**
 * Handler for POST /epicforms/v1.0.0/admin/alerts/test.
 *
 * Sends a test message with a Telegram, Slack or Discord alert's settings
 * as they are in the form editor, published or not. The token or webhook
 * link travels in the request body, from the administrator's browser to
 * this site only; it is not stored, logged or sent back.
 *
 * Body: `{ component, botToken?, chatId?, webhookUrl?, formTitle? }`.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_REST_API_Alert_Test implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response `{ result: true, message }`, or an error whose message says why.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$params = $request->get_json_params();
			$params = is_array( $params ) ? $params : $request->get_body_params();
			$action = Epicformbuilder_Services_Alerts::from_settings( (string) ( $params['component'] ?? '' ), (array) $params );

			if ( null === $action ) {
				return new WP_Error( 'epicforms_alert_unknown', __( 'This isn’t an alert Epic Forms can send.', 'epicforms' ), [ 'status' => 400 ] );
			}

			$problem = Epicformbuilder_Services_Alerts::problem( $action );

			if ( null !== $problem ) {
				return new WP_Error( 'epicforms_alert_settings', $problem, [ 'status' => 400 ] );
			}

			$title  = is_string( $params['formTitle'] ?? null ) ? $params['formTitle'] : '';
			$result = Epicformbuilder_Services_Alerts::test( $action, $title );

			if ( true !== $result ) {
				return new WP_Error( 'epicforms_alert_test_failed', Epicformbuilder_Services_Action_Log::scrub( (string) $result ), [ 'status' => 502 ] );
			}

			return new WP_REST_Response(
				[
					'result'  => true,
					/* translators: %s: Telegram, Slack or Discord. */
					'message' => sprintf( __( '%s accepted the test message. Check that it arrived.', 'epicforms' ), Epicformbuilder_Services_Alerts::name( $action::PROVIDER ) ),
				]
			);
		} catch ( Throwable $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', __( 'The test message couldn’t be sent because of an error on this site.', 'epicforms' ), [ 'status' => 500 ] );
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
