<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
require_once __DIR__ . '/../../admin/class-epicformbuilder-wordpress-preview.php';

/**
 * PUT forms/{form}/accepting: opens or closes a form to new entries without publishing.
 *
 * @since 1.3.0
 */
class Epicformbuilder_Handlers_REST_API_Form_Accepting_Update implements Epicformbuilder_REST_API_Handler {

	/**
	 * Handles the request.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$uid = Epicformbuilder_Wordpress_Preview::sanitize_form_id( (string) ( $request->get_param( 'form' ) ?? '' ) );

			if ( '' === $uid ) {
				return new WP_Error( 'epicforms_invalid_form', __( 'Invalid form.', 'epicforms' ), [ 'status' => 400 ] );
			}

			$accepting = rest_sanitize_boolean( $request->get_param( 'accepting' ) );

			if ( ! Epicformbuilder_Repositories_Form_Drafts::set_accepting( $uid, $accepting ) ) {
				return new WP_Error( 'epicforms_form_not_found', __( 'Form not found.', 'epicforms' ), [ 'status' => 404 ] );
			}

			return new WP_REST_Response( [ 'accepting' => Epicformbuilder_Repositories_Form_Drafts::is_accepting( $uid ) ] );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * Returns the endpoint JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}
}
