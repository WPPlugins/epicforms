<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/**
 * POST admin/settings/spam-check (since 1.5.0): checks the site's spam check
 * keys with the service, then saves them. Body
 * `{ service, siteKey, secret?, threshold, token? }`, where `token` is one
 * the owner's browser just got with the site key; a missing secret keeps the
 * saved one, service '' clears the keys. The secret is never returned.
 */
class Epicformbuilder_Handlers_REST_API_Spam_Check_Update implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback function
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		$body = json_decode( $request->get_body(), true );
		$body = is_array( $body ) ? $body : [];

		$service = isset( $body['service'] ) && is_string( $body['service'] ) ? trim( $body['service'] ) : '';

		if ( '' === $service ) {
			Epicformbuilder_Services_Spam_Check_Keys::save( '', '', '', Epicformbuilder_Services_Spam_Check_Keys::threshold() );
			Epicformbuilder_Services_Captcha::forget_configured_providers();

			return self::saved( 'valid' );
		}

		if ( ! in_array( $service, Epicformbuilder_Services_Spam_Check_Keys::SERVICES, true ) ) {
			return self::invalid( __( 'Choose a spam check service.', 'epicforms' ) );
		}

		$site_key = isset( $body['siteKey'] ) && is_string( $body['siteKey'] ) ? trim( $body['siteKey'] ) : '';

		if ( '' === $site_key ) {
			return self::invalid( __( 'Add the site key.', 'epicforms' ) );
		}

		$secret = isset( $body['secret'] ) && is_string( $body['secret'] ) ? trim( $body['secret'] ) : '';
		$keep   = '' === $secret;

		// A saved secret belongs to the saved service: switching service needs
		// that service's secret.
		if ( $keep && ( '' === Epicformbuilder_Services_Spam_Check_Keys::secret() || Epicformbuilder_Services_Spam_Check_Keys::service() !== $service ) ) {
			return self::invalid( __( 'Add the secret key.', 'epicforms' ) );
		}

		$threshold = $body['threshold'] ?? Epicformbuilder_Services_Spam_Check_Keys::DEFAULT_THRESHOLD;

		if ( ! is_numeric( $threshold ) || (float) $threshold < 0 || (float) $threshold > 1 ) {
			return self::invalid( __( 'Choose a score between 0.0 and 1.0.', 'epicforms' ) );
		}

		$use_secret = $keep ? Epicformbuilder_Services_Spam_Check_Keys::secret() : $secret;
		$token      = isset( $body['token'] ) && is_string( $body['token'] ) ? trim( $body['token'] ) : '';

		// A real token from the owner's browser settles the keys; without
		// one (the service wanted a puzzle, or its script didn't load here),
		// a dummy token tells what it can.
		$check = '' !== $token && strlen( $token ) <= 4096
			? Epicformbuilder_Services_Spam_Check_Keys::confirm( $service, $site_key, $use_secret, $token )
			: Epicformbuilder_Services_Spam_Check_Keys::check_keys( $service, $site_key, $use_secret );

		// Without a real token the site key and the domain are unproven: the
		// dummy token checks at most Cloudflare's secret.
		if ( '' === $token && 'valid' === $check ) {
			$check = 'unconfirmed';
		}

		if ( 'rejected' === $check ) {
			return new WP_Error(
				'epicforms_spam_check_keys_rejected',
				__( "The service didn't accept these keys. Check you copied both keys from the same site.", 'epicforms' ),
				[ 'status' => 400 ]
			);
		}

		Epicformbuilder_Services_Spam_Check_Keys::save( $service, $site_key, $keep ? null : $secret, (float) $threshold );
		Epicformbuilder_Services_Captcha::forget_configured_providers();

		return self::saved( $check );
	}

	/**
	 * The answer after a save: what the check found, and the saved settings
	 * without the secret.
	 *
	 * @param string $check 'valid', 'unconfirmed' or 'unreachable'.
	 *
	 * @return WP_REST_Response
	 */
	private static function saved( string $check ): WP_REST_Response {
		return new WP_REST_Response(
			[
				'result'     => true,
				'check'      => $check,
				'spam_check' => Epicformbuilder_Services_Spam_Check_Keys::for_admin(),
			]
		);
	}

	/**
	 * A 400 for a form the owner must correct.
	 *
	 * @param string $message What to correct.
	 *
	 * @return WP_Error
	 */
	private static function invalid( string $message ): WP_Error {
		return new WP_Error( 'epicforms_spam_check_invalid', $message, [ 'status' => 400 ] );
	}

	/**
	 * Returns JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [
			'$schema' => 'http://json-schema.org/draft-04/schema#',
			'oneOf'   => [
				[
					'title'      => 'result',
					'type'       => 'object',
					'properties' => [
						'result'     => [
							'type'     => 'boolean',
							'readonly' => true,
						],
						'check'      => [
							'description' => esc_html__( 'Whether the service confirmed the keys: valid, unconfirmed or unreachable.', 'epicforms' ),
							'type'        => 'string',
							'readonly'    => true,
						],
						'spam_check' => [
							'description' => esc_html__( 'The saved spam check settings, without the secret.', 'epicforms' ),
							'type'        => 'object',
							'readonly'    => true,
						],
					],
				],
				[
					'title'      => 'error',
					'type'       => 'object',
					'properties' => [
						'code'    => [
							'type'     => 'string',
							'readonly' => true,
						],
						'message' => [
							'type'     => 'string',
							'readonly' => true,
						],
						'data'    => [
							'type'     => [ 'null', 'string', 'array', 'object' ],
							'readonly' => true,
						],
					],
				],
			],
		];
	}
}
