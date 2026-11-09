<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-responses.php';

/**
 * Handler for GET /epicforms/v1.0.0/admin/spam[?form=&start=&limit=].
 *
 * One page of the spam folder, newest first, grouped by day like the inbox
 * lists. Without `form`, every form's spam.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_REST_API_Spam_Get implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$form  = $request->get_param( 'form' );
			$start = max( 0, intval( $request->get_param( 'start' ) ?? 0 ) );
			$limit = intval( $request->get_param( 'limit' ) ?? Epicformbuilder_Repositories_Submissions::DEFAULT_LIMIT );
			$limit = $limit > 0 ? min( $limit, 100 ) : Epicformbuilder_Repositories_Submissions::DEFAULT_LIMIT;

			$repository = new Epicformbuilder_Repositories_Submissions( new Epicformbuilder_Factories_Form(), new Epicformbuilder_Factories_Submission() );

			$submissions = $repository->spam( is_string( $form ) && '' !== $form ? $form : null, $start, $limit );

			return new WP_REST_Response( new Epicformbuilder_Views_Json_Responses( $submissions, null ) );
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
