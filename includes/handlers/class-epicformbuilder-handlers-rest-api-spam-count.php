<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';

/**
 * Handler for GET /epicforms/v1.0.0/admin/spam/count[?form=].
 *
 * How many entries the spam folder holds, for the "Spam (N)" switch.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_REST_API_Spam_Count implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response `{ count }`.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$form = $request->get_param( 'form' );

			$repository = new Epicformbuilder_Repositories_Submissions( new Epicformbuilder_Factories_Form(), new Epicformbuilder_Factories_Submission() );

			return new WP_REST_Response( [ 'count' => $repository->count_spam( is_string( $form ) && '' !== $form ? $form : null ) ] );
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
