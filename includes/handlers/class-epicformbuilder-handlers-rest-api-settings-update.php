<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/**
 * Epicformbuilder_Handlers_REST_API_Admin_Settings
 */
class Epicformbuilder_Handlers_REST_API_Settings_Update implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback function
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		$options = json_decode( $request->get_body(), true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				'Invalid JSON in request body.',
				[ 'status' => 500 ]
			);
		}

		// Handle show_made_by separately — stored as its own WP option, and
		// left as it is while an add-on has the setting off.
		if ( array_key_exists( 'show_made_by', $options ) ) {
			if ( Epicformbuilder_Services_Admin_Features::enabled( 'madeBySetting' ) ) {
				Epicformbuilder_Owner_Settings::update( 'epicforms_show_made_by', (bool) $options['show_made_by'] );
			}
			unset( $options['show_made_by'] );
		}

		// Drop any key that isn't a known setting before it reaches the
		// epicforms_settings option, so an unexpected key in the request body
		// can't be persisted.
		$raw     = $options;
		$options = array_intersect_key( $options, array_flip( self::allowed_keys() ) );

		// Debug logging is a switch in the request and a 7-day deadline in the
		// store, so a client can't pick its own end time.
		if ( array_key_exists( 'debug_logging', $raw ) ) {
			$options[ Epicformbuilder_Services_Settings::SETTING_DEBUG_LOGGING_UNTIL ] = filter_var( $raw['debug_logging'], FILTER_VALIDATE_BOOLEAN )
				? time() + Epicformbuilder_Services_Logger::DEBUG_DAYS * DAY_IN_SECONDS
				: 0;
		}

		$settings = Epicformbuilder_Owner_Settings::get( 'epicforms_settings', [] );
		$options  = array_merge( $settings, $options );

		if ( ! Epicformbuilder_Owner_Settings::update( 'epicforms_settings', $options ) ) {
			if ( ! empty( $options ) && $options !== $settings ) {
				return new WP_Error(
					'epicforms_rest_api_failure',
					'Settings update has failed.',
					[ 'status' => 500 ]
				);
			}
		}

		return new WP_REST_Response( [ 'result' => true ] );
	}

	/**
	 * Keys accepted into the epicforms_settings option.
	 *
	 * The show_made_by key is not included here: it is stripped from
	 * $options above and persisted to its own epicforms_show_made_by option
	 * instead.
	 *
	 * @return array
	 */
	private static function allowed_keys(): array {
		return [
			Epicformbuilder_Services_Settings::SETTING_DELETE_DATA_ON_UNINSTALL,
			Epicformbuilder_Services_Settings::SETTING_HONEYPOT,
		];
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
					'type'        => 'boolean',
					'description' => esc_html__( 'Returns true if settings were saved successfully.', 'epicforms' ),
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
