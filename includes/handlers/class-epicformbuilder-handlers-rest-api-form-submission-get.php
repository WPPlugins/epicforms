<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/* Submissions. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';

/* Submission views. */
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-response.php';


class Epicformbuilder_Handlers_REST_API_Form_Submission_Get implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$submission = $request->get_param( 'submission' ) ?? '';

			$form_factory           = new Epicformbuilder_Factories_Form();
			$submission_factory     = new Epicformbuilder_Factories_Submission();
			$submissions_repository = new Epicformbuilder_Repositories_Submissions( $form_factory, $submission_factory );

			$output = $submissions_repository->get( $submission );

			/**
			 * Fires after getting the submission.
			 *
			 * @param Epicformbuilder_Models_Submission $submission The submission.
			 */
			if ( $output['submission'] instanceof Epicformbuilder_Models_Submission ) {
				do_action( 'epicforms_submission_view', $output['submission'] ?? null );
			}
			return new WP_REST_Response( new Epicformbuilder_Views_Json_Response( $output ) );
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
