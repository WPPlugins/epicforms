<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface Epicformbuilder_REST_API_Handler {

	/**
	 * Provides action logic and response
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request );

	/**
	 * Returns JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array;
}
