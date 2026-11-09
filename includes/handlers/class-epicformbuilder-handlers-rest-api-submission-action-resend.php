<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-action-log.php';

/**
 * Handler for POST /epicforms/v1.0.0/admin/submissions/{submission}/actions/{action}/resend.
 *
 * Sends one email (or add-on action) of an entry again, with the latest
 * published form's settings applied to the stored answers, and answers
 * with the entry's updated status list.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_REST_API_Submission_Action_Resend implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response `{ result, actionLog: { rows, blocked } }`.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$params = $request->get_url_params();
			$log    = Epicformbuilder_Services_Action_Log::resend( (string) ( $params['submission'] ?? '' ), (string) ( $params['action'] ?? '' ) );

			if ( is_wp_error( $log ) ) {
				return $log;
			}

			return new WP_REST_Response(
				[
					'result'    => true,
					'actionLog' => $log,
				]
			);
		} catch ( Throwable $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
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
