<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Actions. */
require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-statistics.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-spam-verdict.php';

/**
 * Handler for GET /epicforms/v1.0.0/public/config.
 *
 * Owner-optional (since 1.6.0): when the owner is unknown it answers with
 * the install-wide parts only, the routes and add-ons, and the defaults of
 * the owner's settings.
 */
class Epicformbuilder_Handlers_REST_API_Public_Config implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback function
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 * @throws Exception When the routes filter or addons lookup fails.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$routes = apply_filters( 'epicforms_routes', [] );
			// Since 1.6.0: an owner nobody can tell has no settings to read,
			// so its page gets the defaults (no made-by badge, the honeypot on).
			$known  = Epicformbuilder_Owner::known();
			$output = [
				'__NAMED_ROUTES__' => $routes,
				'__MADE_BY__'      => $known && (bool) Epicformbuilder_Owner_Settings::get( 'epicforms_show_made_by', false ),
				// Since 1.2.0: whether forms render the hidden honeypot field.
				'__HONEYPOT__'     => ! $known || Epicformbuilder_Services_Spam_Verdict::honeypot_enabled(),
				'__PLUGINS__'      => Epicformbuilder_Services_Addons::get_active(),
			];

			return new WP_REST_Response( $output );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * Returns the endpoint's JSON schema.
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [
			// This tells the spec of JSON Schema we are using which is draft 4.
			'$schema' => 'http://json-schema.org/draft-04/schema#',
			'oneOf'   => [
				[
					// The title property marks the identity of the resource.
					'title'      => 'config',
					'type'       => 'object',
					'properties' => [
						'__NAMED_ROUTES__' => [
							'description' => esc_html__( 'Application REST API routes.', 'epicforms' ),
							'type'        => 'array',
							'readonly'    => true,
							'items'       => [
								'type'       => 'object',
								'properties' => [],
							],
						],
						'__PLUGINS__'      => [
							'description' => esc_html__( 'List of Epic Forms Builder Add-ons.', 'epicforms' ),
							'type'        => 'array',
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
