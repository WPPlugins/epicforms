<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-services-rate-limit.php';
require_once __DIR__ . '/class-epicformbuilder-services-submission-token.php';
require_once __DIR__ . '/class-epicformbuilder-services-upload-rules.php';
require_once __DIR__ . '/class-epicformbuilder-services-pending-values.php';
require_once __DIR__ . '/class-epicformbuilder-services-availability.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';

/**
 * Authorisation for the public File field routes (upload, remove).
 *
 * Both are public (a visitor filling in a published form) and authorise
 * here, in this order:
 *
 * 1. the per-IP rate limit (REMOTE_ADDR only, never a forwarded header) -
 *    first, so requests with a missing or forged token count too;
 * 2. the `X-Epicforms-Submission` token verifies and was issued for the
 *    route's form (route parameter only, never a body or query value);
 * 3. the per-token rate limit - both limits before the form is loaded;
 * 4. the field exists on the published form (any step) and is a File field;
 * 5. the form takes entries (its switch, dates and total; not a person's
 *    limit, since no one is identified yet).
 *
 * Visitor errors are fixed strings; nothing from the request is echoed.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_Upload_Guard {

	/**
	 * Requests per submission token per minute.
	 *
	 * @var int
	 */
	public const TOKEN_LIMIT = 60;

	/**
	 * Requests per IP address per minute.
	 *
	 * @var int
	 */
	public const IP_LIMIT = 300;

	/**
	 * Authorises a request for one field.
	 *
	 * @param WP_REST_Request $request Request with `form` and `field` route params.
	 *
	 * @return array{token: Epicformbuilder_Models_Submission_Token, form: Epicformbuilder_Models_Form, form_uid: string, field_id: string, field: object}|WP_Error
	 */
	public static function check( WP_REST_Request $request ) {
		$params   = $request->get_url_params();
		$form_uid = isset( $params['form'] ) ? (string) $params['form'] : '';
		$field_id = isset( $params['field'] ) ? (string) $params['field'] : '';

		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		if ( '' !== $ip && Epicformbuilder_Services_Rate_Limit::exceeded( 'upload-ip:' . $ip, self::IP_LIMIT, MINUTE_IN_SECONDS ) ) {
			return self::too_many();
		}

		$token = Epicformbuilder_Services_Submission_Token::verify( (string) $request->get_header( 'X-Epicforms-Submission' ) );

		if ( null === $token || '' === $form_uid || $token->form_uid !== $form_uid ) {
			return new WP_Error(
				'epicforms_upload_session',
				__( 'This form session has expired. Please reload the page and try again.', 'epicforms' ),
				[ 'status' => 403 ]
			);
		}

		if ( Epicformbuilder_Services_Rate_Limit::exceeded( 'upload:' . $token->uid, self::TOKEN_LIMIT, MINUTE_IN_SECONDS ) ) {
			return self::too_many();
		}

		$form  = ( new Epicformbuilder_Repositories_Forms( new Epicformbuilder_Factories_Form() ) )->get( $form_uid );
		$field = $form instanceof Epicformbuilder_Models_Form && empty( $form->is_deleted ) && '' !== $field_id
			? self::field_in( $form, $field_id )
			: null;

		if ( null === $field || ! Epicformbuilder_Services_Upload_Rules::is_upload_field( $field ) ) {
			return new WP_Error(
				'epicforms_field_not_found',
				__( 'That field does not accept uploads.', 'epicforms' ),
				[ 'status' => 400 ]
			);
		}

		// Not a visitor's own entry yet, so only the form's switch, dates and
		// total apply here (no person check).
		$state = Epicformbuilder_Services_Availability::state( $form );

		if ( Epicformbuilder_Services_Availability::OPEN !== $state['code'] ) {
			return Epicformbuilder_Services_Availability::unavailable( $state );
		}

		return [
			'token'    => $token,
			'form'     => $form,
			'form_uid' => $form_uid,
			'field_id' => $field_id,
			'field'    => $field,
		];
	}

	/**
	 * A field of a form, searched across every step.
	 *
	 * @param mixed  $form     Form model.
	 * @param string $field_id Field id.
	 *
	 * @return object|null
	 */
	public static function field_in( $form, string $field_id ) {
		foreach ( isset( $form->json->steps ) ? (array) $form->json->steps : [] as $step ) {
			foreach ( isset( $step->fields ) ? (array) $step->fields : [] as $field ) {
				if ( isset( $field->id ) && $field_id === (string) $field->id ) {
					return $field;
				}
			}
		}

		return null;
	}

	/**
	 * This session's recorded items for the field.
	 *
	 * @param array $ctx check() context.
	 *
	 * @return array item_key => row
	 */
	public static function recorded( array $ctx ): array {
		$recorded = Epicformbuilder_Services_Pending_Values::get( $ctx['token']->uid );

		return isset( $recorded[ $ctx['field_id'] ] ) && is_array( $recorded[ $ctx['field_id'] ] ) ? $recorded[ $ctx['field_id'] ] : [];
	}

	/**
	 * The rate-limit refusal.
	 *
	 * @return WP_Error
	 */
	private static function too_many(): WP_Error {
		return new WP_Error(
			'epicforms_too_many_requests',
			__( 'Too many uploads. Please wait a moment and try again.', 'epicforms' ),
			[ 'status' => 429 ]
		);
	}
}
