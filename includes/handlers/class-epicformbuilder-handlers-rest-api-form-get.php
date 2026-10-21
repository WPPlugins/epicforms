<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
/* Data filters. */
require_once __DIR__ . '/../repositories/conditions/class-epicformbuilder-repositories-conditions-form-between-dates.php';
/* Data models. */
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';

/** View */
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-form-for-public.php';

require_once __DIR__ . '/../services/class-epicformbuilder-services-submission-token.php';

/**
 * Handler for GET /epicforms/v1.0.0/form/{form}.
 */
class Epicformbuilder_Handlers_REST_API_Form_Get implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback function
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		// Route params only: get_param() would return a JSON/query-string
		// value ahead of the URL segment on every HTTP method.
		$uid = $request->get_url_params()['form'] ?? '';
		try {
			$form_factory    = new Epicformbuilder_Factories_Form();
			$form_repository = new Epicformbuilder_Repositories_Forms( $form_factory );

			$form = $form_repository->get( $uid );

			// A deleted form keeps its rows (soft delete), so it must be
			// filtered here or it would still render and mint tokens.
			$found = Epicformbuilder_Models_No_Form::class !== get_class( $form )
				&& empty( $form->is_deleted );

			$output = $found
				? new Epicformbuilder_Views_Json_Form_For_Public( $form->json )
				: new stdClass();

			$response = new WP_REST_Response( $output );

			if ( $found ) {
				// The renderer needs an identifier for the submission it is about to
				// prepare, so uploads and payments can be attached to it before that
				// submission exists. It travels as a header to leave the form JSON
				// contract untouched, and must never be cached: a shared token would
				// hand several visitors the same submission. Issued only when the
				// form actually resolves, so a bogus or deleted form UID cannot mint
				// a token the submission endpoint would later have to fend off.
				$response->header( 'X-Epicforms-Submission', Epicformbuilder_Services_Submission_Token::issue( $uid ) );
			}

			$response->header( 'Cache-Control', 'no-store' );

			return $response;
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
