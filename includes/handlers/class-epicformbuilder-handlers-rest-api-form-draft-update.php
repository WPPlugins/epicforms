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

class Epicformbuilder_Handlers_REST_API_Form_Draft_Update implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		// A host or WordPress Playground can hand over a PATCH without its
		// body. Refuse anything that is not a form, rather than fataling or
		// overwriting the draft with nothing.
		$form = json_decode( $request->get_body(), true );
		if ( ! is_array( $form ) || ! isset( $form['steps'] ) || ! is_array( $form['steps'] ) ) {
			return new WP_Error(
				'epicforms_invalid_form',
				__( 'The form could not be saved: the request did not contain the form.', 'epicforms' ),
				[ 'status' => 400 ]
			);
		}

		try {
			$uid                   = $request->get_param( 'form' ) ?? '';
			$form_factory          = new Epicformbuilder_Factories_Form();
			$form_draft_repository = new Epicformbuilder_Repositories_Form_Drafts( $form_factory );
			$draft                 = $form_draft_repository->get( $uid );
			if ( Epicformbuilder_Models_No_Form::class === get_class( $draft ) ) {
				return new WP_Error(
					'epicforms_rest_api_failure',
					'Form Draft not found',
					[ 'status' => 404 ]
				);
			}
			$draft  = $form_factory->draft(
				$draft->uid,
				$request->get_body(),
				$draft->is_deleted,
				$draft->created_utc->format( 'Y-m-d H:i:s' ),
				( new DateTime( 'now', new DateTimeZone( 'UTC' ) ) )->format( 'Y-m-d H:i:s' )
			);
			$output = $form_draft_repository->upsert( $draft );

			return new WP_REST_Response( [ 'result' => $output ] );
		} catch ( Throwable $e ) {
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
