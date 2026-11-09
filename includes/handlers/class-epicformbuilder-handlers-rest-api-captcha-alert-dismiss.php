<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * REST API: Epicformbuilder_Handlers_REST_API_Captcha_Alert_Dismiss class
 *
 * @package Epicformbuilder\REST_API
 */

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-captcha-alert.php';

/**
 * Handler for POST /epicforms/v1.0.0/admin/captcha-alert/dismiss: hides the
 * captcha problem alert until something new goes wrong.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_REST_API_Captcha_Alert_Dismiss implements Epicformbuilder_REST_API_Handler {

	/**
	 * Dismisses the alert.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		Epicformbuilder_Services_Captcha_Alert::dismiss();

		return new WP_REST_Response( [ 'result' => true ] );
	}

	/**
	 * Returns the endpoint's JSON schema.
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}
}
