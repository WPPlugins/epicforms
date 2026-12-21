<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/**
 * Epicformbuilder_Handlers_REST_API_Log_Problems: the explained problems of the current owner.
 *
 * @since 1.7.0
 */
class Epicformbuilder_Handlers_REST_API_Log_Problems implements Epicformbuilder_REST_API_Handler {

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
		try {
			return new WP_REST_Response( Epicformbuilder_Services_Log_Problems::for_owner() );
		} catch ( Epicformbuilder_Owner_Unknown $e ) {
			// Owner_Rest turns it into the 403.
			throw $e;
		} catch ( Exception $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
		}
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
					'title'      => 'log-problems',
					'type'       => 'object',
					'properties' => [
						'problems'   => [
							'description' => esc_html__( 'Problems from the last seven days that still need attention, each with an explanation.', 'epicforms' ),
							'type'        => 'array',
							'items'       => [ 'type' => 'object' ],
						],
						'quiet'      => [
							'description' => esc_html__( 'Things recorded that need nothing from you', 'epicforms' ),
							'type'        => 'array',
							'items'       => [ 'type' => 'object' ],
						],
						'debugUntil' => [
							'description' => esc_html__( 'Unix time debug logging stays on until; 0 when it is off.', 'epicforms' ),
							'type'        => 'integer',
						],
						'since'      => [
							'description' => esc_html__( 'Unix time the report starts from.', 'epicforms' ),
							'type'        => 'integer',
						],
					],
					'required'   => [ 'problems', 'quiet', 'debugUntil', 'since' ],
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
