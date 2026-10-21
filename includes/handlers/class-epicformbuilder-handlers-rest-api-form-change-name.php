<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';

/* Factories. */
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';


class Epicformbuilder_Handlers_REST_API_Form_Change_Name implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$uid         = $request->get_param( 'form' ) ?? '';
			$name        = $request->get_param( 'title' ) ?? '';
			$description = $request->get_param( 'description' ) ?? '';

			$form_factory          = new Epicformbuilder_Factories_Form();
			$form_repository       = new Epicformbuilder_Repositories_Forms( $form_factory );
			$form_draft_repository = new Epicformbuilder_Repositories_Form_Drafts( $form_factory );

			$form       = $form_repository->get( $uid );
			$draft_form = $form_draft_repository->get( $uid );

			if ( Epicformbuilder_Models_No_Form::class === get_class( $draft_form ) ) {
				return new WP_Error(
					'epicforms_rest_api_failure',
					'Form not found',
					[ 'status' => 404 ]
				);
			}

			$draft_form->json->title       = $name;
			$draft_form->json->description = $description;
			$draft_saved                   = $form_draft_repository->upsert( $draft_form );

			$form_saved = true;
			if ( Epicformbuilder_Models_Form::class === get_class( $form ) ) {
				$form->json->title       = $name;
				$form->json->description = $description;
				$form_saved              = $form_repository->upsert( $form );
			}

			return new WP_REST_Response( [ 'result' => $draft_saved && $form_saved ] );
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
