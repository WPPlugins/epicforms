<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/**
 * Epicformbuilder_Handlers_REST_API_Admin_Settings
 */
class Epicformbuilder_Handlers_REST_API_Settings_Get implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback function
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 * @throws Exception Exception.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$settings = Epicformbuilder_Owner_Settings::get( 'epicforms_settings', [] );
			$settings = is_array( $settings ) ? $settings : [];

			$settings['debug_logging_until'] = (int) ( $settings['debug_logging_until'] ?? 0 );

			// The spam check secret has its own option and is never sent; the
			// dashboard learns only whether one is saved.
			$settings['spam_check'] = Epicformbuilder_Services_Spam_Check_Keys::for_admin();

			return new WP_REST_Response( $settings );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * Returns JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [
			// This tells the spec of JSON Schema we are using, which is draft 4.
			'$schema' => 'http://json-schema.org/draft-04/schema#',
			'oneOf'   => [
				[
					'title'       => 'result',
					'type'        => 'object',
					'description' => esc_html__( 'Returns true if settings were saved successfully.', 'epicforms' ),
					'properties'  => [
						'debug_logging_until' => [
							'description' => esc_html__( 'Unix time until which Debug logging is on.', 'epicforms' ),
							'type'        => 'integer',
							'readonly'    => true,
						],
					],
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
