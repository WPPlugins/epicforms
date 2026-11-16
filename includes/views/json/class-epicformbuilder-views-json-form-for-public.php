<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../../services/class-epicformbuilder-services-files.php';
require_once __DIR__ . '/../../services/class-epicformbuilder-services-confirmation-email.php';
require_once __DIR__ . '/../../models/form/json/action/class-epicformbuilder-models-form-json-action-redirect-after-submit.php';
require_once __DIR__ . '/../../services/class-epicformbuilder-services-captcha.php';
require_once __DIR__ . '/../../services/class-epicformbuilder-services-alerts.php';

class Epicformbuilder_Views_Json_Form_For_Public implements JsonSerializable {

	/** Keys that look like credentials are never sent to visitors, whatever the component. */
	const SECRET_KEY_PATTERN = '/(secret|token|password|apikey|api_key|accesskeyid|bucketname|privatekey|clientsecret|transactionkey|webhook)/i';

	private Epicformbuilder_Models_Form_Json $json;

	/**
	 * Json View
	 *
	 * @param Epicformbuilder_Models_Form_Json $json
	 */
	public function __construct( Epicformbuilder_Models_Form_Json $json ) {
		$this->json = $json;
	}

	/**
	 * Removes any key that looks like a credential, whatever the component.
	 * This runs for every field and action instead of a per-component
	 * allow-list, so an add-on's new credential field is stripped by default.
	 *
	 * @param array $part A field or action, already cast to an array.
	 *
	 * @return array
	 */
	private static function strip_secrets( array $part ): array {
		return array_filter(
			$part,
			fn( $k ) => 1 !== preg_match( self::SECRET_KEY_PATTERN, (string) $k ),
			ARRAY_FILTER_USE_KEY
		);
	}

	/**
	 * Core's own narrowing of one action for the public form, before add-ons
	 * get their look through `epicforms_public_action`: the captcha core
	 * checks, the alerts and the Confirmation email lose their settings, a
	 * Redirect keeps only a safe URL.
	 *
	 * @param array       $action     The action, credential-like keys already removed.
	 * @param string|null $captcha_id The id of the one captcha core checks, if any.
	 *
	 * @return array
	 */
	private static function core_for_public( array $action, ?string $captcha_id ): array {
		if ( null !== $captcha_id && ( $action['id'] ?? null ) === $captcha_id ) {
			return Epicformbuilder_Services_Captcha::for_public( $action );
		}

		// Telegram, Slack and Discord alerts: the form needs none of their settings.
		if ( isset( Epicformbuilder_Services_Alerts::components()[ (string) ( $action['component'] ?? '' ) ] ) ) {
			return Epicformbuilder_Services_Alerts::for_public( $action );
		}

		return Epicformbuilder_Models_Form_Json_Action_Redirect_After_Submit::for_public(
			Epicformbuilder_Services_Confirmation_Email::minimise_for_public( $action )
		);
	}

	/**
	 * Serialize data
	 *
	 * @return array
	 * @throws Exception
	 */
	public function jsonSerialize(): array {

		// it's a trick to cast to array.
		$data = json_decode( wp_json_encode( $this->json ), true );

		// The schedule and limits are the server's business: the public form
		// learns the outcome from the form endpoint, never the numbers.
		unset( $data['availability'] );

		// Add-ons' form settings are theirs: they put back what their public part needs.
		unset( $data['addons'] );

		foreach ( $data['steps'] as $s => $step ) {
			$data['steps'][ $s ]['fields'] = array_map(
				/**
				 * Filters one field as sent to the public form renderer.
				 *
				 * @since 1.0.0
				 *
				 * @param array $field Field data with credential-like keys removed.
				 */
				fn( $field ) => (array) apply_filters( 'epicforms_public_field', Epicformbuilder_Services_Files::for_public( self::strip_secrets( $field ) ) ),
				$step['fields'] ?? []
			);
		}

		// The one captcha core checks (none when an add-on owns the form's
		// captcha component): the public form runs it, and only it.
		$captcha    = Epicformbuilder_Services_Captcha::core_action( is_array( $this->json->actions ?? null ) ? $this->json->actions : [] );
		$captcha_id = null !== $captcha ? $captcha->id : null;

		$data['actions'] = array_map(
			/**
			 * Filters one action as sent to the public form renderer.
			 *
			 * A Redirect's `url` is already narrowed to a safe http(s) address
			 * (or '') by then. Add-ons' `addons` settings are left out (since
			 * 1.2.0): put back what your public part needs.
			 *
			 * @since 1.0.0
			 *
			 * @param array $action Action data with credential-like keys removed.
			 */
			fn( $action ) => (array) apply_filters( 'epicforms_public_action', self::core_for_public( self::strip_secrets( array_diff_key( $action, [ 'addons' => true ] ) ), $captcha_id ) ),
			$data['actions'] ?? []
		);

		$data['pinned'] = array_map(
			/**
			 * Filters one pinned component as sent to the public form renderer.
			 *
			 * @since 1.1.0
			 *
			 * @param array $item Pinned component data with credential-like keys removed.
			 */
			fn( $item ) => (array) apply_filters( 'epicforms_public_pinned', self::strip_secrets( (array) $item ) ),
			$data['pinned'] ?? []
		);

		/**
		 * Filters the whole form as sent to the public form renderer, after
		 * core has narrowed every field, action and pinned component and left
		 * out the schedule and entry limits and the add-ons' form settings
		 * (`addons`). An add-on puts back, under its own key in `addons`, what
		 * its public part needs; never put a secret there.
		 *
		 * @since 1.3.0
		 *
		 * @param array                             $data Form data as sent to the public renderer.
		 * @param Epicformbuilder_Models_Form_Json $json The form, as stored (with its `addons`).
		 */
		return (array) apply_filters( 'epicforms_public_form', $data, $this->json );
	}
}
