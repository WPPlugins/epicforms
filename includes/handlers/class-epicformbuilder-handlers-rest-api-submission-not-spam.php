<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-spam-folder.php';

/**
 * Handler for POST /epicforms/v1.0.0/admin/submissions/{submission}/not-spam.
 *
 * Moves a spam entry to the inbox. Unless the owner had put it in the spam
 * folder by hand, its notifications and integrations run now, once.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_REST_API_Submission_Not_Spam implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response `{ result, notified, message }`.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$result = Epicformbuilder_Services_Spam_Folder::not_spam( (string) ( $request->get_url_params()['submission'] ?? '' ) );

			if ( is_wp_error( $result ) ) {
				return $result;
			}

			return new WP_REST_Response(
				[
					'result'   => true,
					'notified' => $result['notified'],
					'message'  => $result['message'],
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
