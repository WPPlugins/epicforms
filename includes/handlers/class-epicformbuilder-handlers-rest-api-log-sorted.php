<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/**
 * Epicformbuilder_Handlers_REST_API_Log_Sorted: marks a problem as sorted.
 *
 * @since 1.7.0
 */
class Epicformbuilder_Handlers_REST_API_Log_Sorted implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback function
	 *
	 * @since 1.7.0
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told; Owner_Rest answers 403.
	 */
	public static function callback( WP_REST_Request $request ) {
		// The route's args check and convert these first (from JSON or a
		// form body); this guards a direct call.
		$key  = $request->get_param( 'key' );
		$last = $request->get_param( 'last' );
		if ( is_string( $last ) && 1 === preg_match( '/^\d{1,12}$/D', $last ) ) {
			$last = (int) $last;
		}

		if ( ! is_string( $key ) || '' === $key || strlen( $key ) > Epicformbuilder_Services_Log_Problems::MAX_KEY_BYTES || ! is_int( $last ) || $last <= 0 ) {
			return new WP_Error( 'epicforms_invalid_request', __( 'Send a problem key and the time of its newest entry.', 'epicforms' ), [ 'status' => 400 ] );
		}

		try {
			// A time in the future would hide the problem for good.
			Epicformbuilder_Services_Log_Problems::mark_sorted( $key, min( $last, time() ) );
		} catch ( Epicformbuilder_Owner_Unknown $e ) {
			// Owner_Rest turns it into the 403.
			throw $e;
		} catch ( Exception $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
		}

		return new WP_REST_Response( [ 'result' => true ] );
	}

	/**
	 * Returns JSON schema
	 *
	 * @since 1.7.0
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [
			'$schema' => 'http://json-schema.org/draft-04/schema#',
			'oneOf'   => [
				[
					'title'      => 'log-sorted',
					'type'       => 'object',
					'properties' => [
						'result' => [
							'description' => esc_html__( 'True when the problem was marked as sorted.', 'epicforms' ),
							'type'        => 'boolean',
						],
					],
					'required'   => [ 'result' ],
				],
				[
					'title'      => 'error',
					'type'       => 'object',
					'properties' => [
						'code'    => [
							'description' => esc_html__( 'Response error code.', 'epicforms' ),
							'type'        => 'string',
							'readonly'    => true,
						],
						'message' => [
							'description' => esc_html__( 'Response error message.', 'epicforms' ),
							'type'        => 'string',
							'readonly'    => true,
						],
						'data'    => [
							'description' => esc_html__( 'Additional response data.', 'epicforms' ),
							'type'        => [ 'null', 'string', 'array', 'object' ],
							'readonly'    => true,
						],
					],
				],
			],
		];
	}
}
