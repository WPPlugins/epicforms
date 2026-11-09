<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-models-form-json-part.php';

/**
 * Class Json Action.
 *
 * @package Form\Actions
 */
class Epicformbuilder_Models_Form_Json_Action implements Epicformbuilder_Models_Form_Json_Part {

	public const BUILT_IN_TAGS             = [ 'submission' ];
	public const TYPE_RECAPTCHA_V3         = 'ReCaptchaV3';
	public const TYPE_TURNSTILE            = 'Turnstile'; // Cloudflare Turnstile, since 1.2.0.
	public const TYPE_HCAPTCHA             = 'HCaptcha'; // The hCaptcha check, since 1.2.0.
	public const TYPE_TELEGRAM             = 'Telegram'; // Instant alert to a Telegram chat, since 1.2.0.
	public const TYPE_SLACK                = 'Slack'; // Instant alert to a Slack channel, since 1.2.0.
	public const TYPE_DISCORD              = 'Discord'; // Instant alert to a Discord channel, since 1.2.0.
	public const TYPE_MAILCHIMP            = 'Mailchimp';
	public const TYPE_ZAPIER               = 'Zapier';
	public const TYPE_REDIRECT             = 'Redirect';
	public const TYPE_NOTIFICATION         = 'Notification';
	/**
	 * The confirmation email to the person who filled in the form. Stored
	 * as `Autoresponder`, the name it had as an add-on, so forms saved
	 * before it moved into core keep working without a migration.
	 *
	 * @since 1.2.0
	 */
	public const TYPE_CONFIRMATION_EMAIL   = 'Autoresponder';
	public const TYPE_GOOGLE_SHEETS        = 'GoogleSheets';
	public const TYPE_SUCCESS_MESSAGE      = 'SuccessMessage';
	public const TYPE_FAILURE_MESSAGE      = 'FailureMessage';
	public const TYPE_PROCESSING_MESSAGE   = 'ProcessingMessage';
	public const HOOK_ON_NONE              = 'ON_NONE';

	/**
	 * Unique action ID.
	 *
	 * @var string
	 */
	public string $id;

	/**
	 * Action component/type.
	 *
	 * @var string
	 */
	public string $component;

	/**
	 * Action label.
	 *
	 * @var string
	 */
	public string $label = '';

	/**
	 * Action hook.
	 *
	 * @var string
	 */
	public string $hook = self::HOOK_ON_NONE;

	/**
	 * Is action active.
	 *
	 * @var bool
	 */
	public bool $active = true;

	/**
	 * Add-ons' own settings for this action (since 1.2.0), one object per
	 * add-on keyed by its name, e.g. `[ 'pdf' => [ 'attach' => true ] ]`.
	 * Core keeps them with the form, sanitized like `logic`
	 * (Epicformbuilder_Builders_Opaque::addons()), never reads them, and
	 * leaves them out of the public form.
	 *
	 * @var array<string, array>
	 */
	public array $addons = [];

	/**
	 * Frontend application uses SnakeCase variable notations,
	 * so we must use JsonSerializable to prepare proper variable names for it.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		$data = [
			'id'        => $this->id,
			'component' => $this->component,
			'label'     => $this->label,
			'hook'      => $this->hook,
			'active'    => $this->active,
		];

		if ( [] !== $this->addons ) {
			$data['addons'] = $this->addons;
		}

		return $data;
	}
}
