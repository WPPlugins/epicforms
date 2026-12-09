<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/* Submissions. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';

/* Submission views. */
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-response.php';


/**
 * GET admin/submissions/{submission}: one entry, with its form.
 */
class Epicformbuilder_Handlers_REST_API_Form_Submission_Get implements Epicformbuilder_REST_API_Handler {

	/**
	 * Answers the entry and marks it read, or 404 when the caller has no such
	 * entry (or its form is gone).
	 *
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

			// The view is built from the caller's own entry and its form: without
			// them (no such entry, or another owner's) there is nothing to show.
			if ( ! $output['submission'] instanceof Epicformbuilder_Models_Submission || ! $output['form'] instanceof Epicformbuilder_Models_Form ) {
				return new WP_Error( 'epicforms_submission_not_found', __( 'There is no entry with that id.', 'epicforms' ), [ 'status' => 404 ] );
			}

			/**
			 * Fires after getting the submission.
			 *
			 * @param Epicformbuilder_Models_Submission $submission The submission.
			 */
			do_action( 'epicforms_submission_view', $output['submission'] );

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
