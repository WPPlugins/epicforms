<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';

/* Response views. */
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-responses.php';


class Epicformbuilder_Handlers_REST_API_Form_Submissions_Get implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$form_uid = $request->get_param( 'form' ) ?? '';

			$start = intval( $request->get_param( 'start' ) ?? 0 );
			$limit = intval( $request->get_param( 'limit' ) ?? Epicformbuilder_Repositories_Submissions::DEFAULT_LIMIT );

			$form_factory           = new Epicformbuilder_Factories_Form();
			$submission_factory     = new Epicformbuilder_Factories_Submission();
			$submissions_repository = new Epicformbuilder_Repositories_Submissions( $form_factory, $submission_factory );

			$submissions = $submissions_repository->all( $form_uid, $start, $limit );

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

	/**
	 * Returns /epicformbuilder/v1/config endpoint JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}
}
