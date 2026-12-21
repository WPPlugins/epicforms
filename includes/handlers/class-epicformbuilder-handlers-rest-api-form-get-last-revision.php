<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-form-pages.php';
/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
/* Response views. */
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-form-of-last-revision.php';
/* Data filters. */
require_once __DIR__ . '/../repositories/conditions/class-epicformbuilder-repositories-conditions-form-between-dates.php';
/* Data models. */
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';

/**
 * GET admin/forms/{form}: a form's draft and its last published revision.
 */
class Epicformbuilder_Handlers_REST_API_Form_Get_Last_Revision implements Epicformbuilder_REST_API_Handler {

	/**
	 * Answers the form, or 404 when the caller has no draft of that uid.
	 *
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

			// The view is built from the caller's own draft: without one (no such
			// form, or another owner's) there is nothing to show.
			$draft = $form_draft_repository->get( $uid );
			if ( $draft instanceof Epicformbuilder_Models_No_Form ) {
				return new WP_Error( 'epicforms_form_not_found', __( 'Form not found.', 'epicforms' ), [ 'status' => 404 ] );
			}

			$form = $form_repository->get( $uid );

			$links = Epicformbuilder_Services_Form_Pages::links_for( [ $uid ] );

			return new WP_REST_Response( new Epicformbuilder_Views_Json_Form_Of_Last_Revision( $form, $draft, (string) ( $links[ $uid ] ?? '' ) ) );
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
