<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-spam-folder.php';

/**
 * Handler for DELETE /epicforms/v1.0.0/admin/spam[?form=].
 *
 * Delete all spam: deletes for good every spam entry (of one form, or of
 * every form) whose uploaded files can be removed. Works in batches; the
 * dashboard repeats the request while `more` is true.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_REST_API_Spam_Delete implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response `{ result, removed, kept, more }`.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$form = $request->get_param( 'form' );

			$result = Epicformbuilder_Services_Spam_Folder::remove_all( is_string( $form ) && '' !== $form ? $form : null );

			return new WP_REST_Response( [ 'result' => true ] + $result );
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
