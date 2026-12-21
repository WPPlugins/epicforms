<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * REST API: Epicformbuilder_Handlers_REST_API_Captcha_Verify class
 *
 * @package Epicformbuilder\REST_API
 */

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-submission-token.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-rate-limit.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-captcha.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-availability.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-logger.php';

/**
 * Handler for POST /epicforms/v1.0.0/public/form/{form}/captcha/verify.
 *
 * Public: the visitor's browser calls it right before submitting a form with
 * the Spam check, sending the service's token, or `unsure: true` when the
 * service wanted to show a challenge, plus the site key it used. What binds a call to one form load is the signed submission
 * token in the `X-Epicforms-Submission` header, whose UID is also the UID
 * the submission gets. The result is recorded for the spam verdict and is
 * never shown to the visitor, so the answer only says it was recorded.
 *
 * @since 1.2.0
 * @since 1.6.0 The route names its form, and the token must be that form's.
 */
class Epicformbuilder_Handlers_REST_API_Captcha_Verify implements Epicformbuilder_REST_API_Handler {

	/**
	 * Checks the visitor's captcha token and records the result.
	 *
	 * @param WP_REST_Request $request JSON `{ token?, unsure?, siteKey }` plus the `X-Epicforms-Submission` header.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		// Throttle scripted calls before any work and before any provider is
		// called; counted before the token so token-less floods count too.
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		if ( Epicformbuilder_Services_Rate_Limit::exceeded( 'captcha:' . $ip, Epicformbuilder_Services_Captcha::RATE_LIMIT, MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'epicforms_rate_limited', __( 'Too many attempts. Please wait a minute and try again.', 'epicforms' ), [ 'status' => 429 ] );
		}

		$token = Epicformbuilder_Services_Submission_Token::verify( (string) $request->get_header( 'X-Epicforms-Submission' ) );

		// The route's own form, never a body value (a JSON body's `form` key
		// would win over it in get_param()): a token issued for another form
		// is refused, so the path names the form the call is really for.
		$form_uid = $request->get_url_params()['form'] ?? '';

		if ( null === $token || $token->form_uid !== $form_uid ) {
			return new WP_Error(
				'epicforms_invalid_submission_token',
				__( 'This form session has expired. Please reload the page and try again.', 'epicforms' ),
				[ 'status' => 401 ]
			);
		}

		try {
			$form = ( new Epicformbuilder_Repositories_Forms( new Epicformbuilder_Factories_Form() ) )->get( $token->form_uid );
			$live = $form instanceof Epicformbuilder_Models_Form && empty( $form->is_deleted );

			// A form that takes no entries needs no spam check (the switch,
			// dates and total only: no one is identified yet).
			if ( $live ) {
				$state = Epicformbuilder_Services_Availability::state( $form );

				if ( Epicformbuilder_Services_Availability::OPEN !== $state['code'] ) {
					return Epicformbuilder_Services_Availability::unavailable( $state );
				}
			}

			$action = $live ? Epicformbuilder_Services_Captcha::form_action( $form ) : null;

			if ( null === $action ) {
				return new WP_Error(
					'epicforms_captcha_not_configured',
					__( 'This form has no spam protection check.', 'epicforms' ),
					[ 'status' => 400 ]
				);
			}

			$captcha  = $request->get_param( 'token' );
			$site_key = $request->get_param( 'siteKey' );
			$site_key = is_string( $site_key ) ? substr( trim( $site_key ), 0, Epicformbuilder_Services_Captcha::MAX_SITE_KEY_LENGTH ) : '';

			Epicformbuilder_Services_Captcha::verify(
				$token->uid,
				is_string( $captcha ) ? trim( $captcha ) : '',
				true === $request->get_param( 'unsure' ),
				$site_key,
				$token->issued_at,
				$ip
			);

			return new WP_REST_Response( [ 'recorded' => true ] );
		} catch ( Throwable $e ) {
			// Nothing recorded: the verdict sees no record, as for a blocked script.
			Epicformbuilder_Services_Logger::error(
				'epicforms_captcha_verify_failed',
				$e->getMessage(),
				[
					'submission' => $token->uid,
					'form'       => $token->form_uid,
					'exception'  => get_class( $e ),
					'file'       => $e->getFile(),
					'line'       => $e->getLine(),
				]
			);

			return Epicformbuilder_Services_Logger::quiet_error( 'epicforms_rest_api_failure', __( 'The spam protection check could not be recorded.', 'epicforms' ), [ 'status' => 500 ] );
		}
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
