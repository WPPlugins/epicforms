<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
/* Factories. */
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
/* Views. */
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-form-draft.php';

class Epicformbuilder_Handlers_REST_API_Form_Draft_Get implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		$uid = $request->get_param( 'form' ) ?? '';
		try {
			$form_factory          = new Epicformbuilder_Factories_Form();
			$form_draft_repository = new Epicformbuilder_Repositories_Form_Drafts( $form_factory );
			$draft                 = $form_draft_repository->get( $uid );
			$published             = ( new Epicformbuilder_Repositories_Forms( $form_factory ) )->get( $uid );
			return new WP_REST_Response(
				new Epicformbuilder_Views_Json_Form_Draft( $draft, Epicformbuilder_Services_Form_Changes::draft_differs( $draft, $published ) )
			);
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
