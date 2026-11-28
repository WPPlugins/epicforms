<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-form-pages.php';
require_once __DIR__ . '/../../admin/class-epicformbuilder-wordpress-preview.php';

/**
 * POST forms/{form}/page: gives a form its standalone page, or brings a removed one back.
 *
 * @since 1.3.0
 */
class Epicformbuilder_Handlers_REST_API_Form_Page_Enable implements Epicformbuilder_REST_API_Handler {

	/**
	 * Handles the request.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			if ( ! Epicformbuilder_Services_Admin_Features::enabled( 'formPages' ) ) {
				return Epicformbuilder_Services_Admin_Features::refusal();
			}

			$uid = Epicformbuilder_Wordpress_Preview::sanitize_form_id( (string) ( $request->get_param( 'form' ) ?? '' ) );

			if ( '' === $uid ) {
				return new WP_Error( 'epicforms_invalid_form', __( 'Invalid form.', 'epicforms' ), [ 'status' => 400 ] );
			}

			$page = Epicformbuilder_Services_Form_Pages::enable( $uid );

			if ( is_wp_error( $page ) ) {
				return $page;
			}

			return new WP_REST_Response( Epicformbuilder_Services_Form_Pages::summary( $page ) );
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
