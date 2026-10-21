<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
/* Response views. */
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-form-of-last-revision.php';
/* Data filters. */
require_once __DIR__ . '/../repositories/conditions/class-epicformbuilder-repositories-conditions-form-between-dates.php';
/* Data models. */
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';

class Epicformbuilder_Handlers_REST_API_Form_Get_Last_Revision implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		$uid = $request->get_param( 'form' ) ?? '';
		try {
			$form_factory          = new Epicformbuilder_Factories_Form();
			$form_repository       = new Epicformbuilder_Repositories_Forms( $form_factory );
			$form_draft_repository = new Epicformbuilder_Repositories_Form_Drafts( $form_factory );

			$form  = $form_repository->get( $uid );
			$draft = $form_draft_repository->get( $uid );

			return new WP_REST_Response( new Epicformbuilder_Views_Json_Form_Of_Last_Revision( $form, $draft ) );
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
