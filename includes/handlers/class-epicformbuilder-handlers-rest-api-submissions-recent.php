<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';

/* Response views. */
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-responses.php';

class Epicformbuilder_Handlers_REST_API_Submissions_Recent implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$start = intval( $request->get_param( 'start' ) ?? 0 );
			$limit = intval( $request->get_param( 'limit' ) ?? 100 );

			$form_factory           = new Epicformbuilder_Factories_Form();
			$submission_factory     = new Epicformbuilder_Factories_Submission();
			$submissions_repository = new Epicformbuilder_Repositories_Submissions( $form_factory, $submission_factory );

			$submissions = $submissions_repository->get_recent( $start, $limit );

			// @TODO: $limit is not what we want here. We need a blurred submission threshold, not a pagination limit.
			return new WP_REST_Response( new Epicformbuilder_Views_Json_Responses( $submissions, null ) );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	public static function schema(): array {
		return [];
	}
}
