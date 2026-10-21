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
	public const TYPE_MAILCHIMP            = 'Mailchimp';
	public const TYPE_ZAPIER               = 'Zapier';
	public const TYPE_REDIRECT             = 'Redirect';
	public const TYPE_NOTIFICATION         = 'Notification';
	public const TYPE_AUTORESPONDER        = 'Autoresponder';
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
	 * Frontend application uses SnakeCase variable notations,
	 * so we must use JsonSerializable to prepare proper variable names for it.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return [
			'id'        => $this->id,
			'component' => $this->component,
			'label'     => $this->label,
			'hook'      => $this->hook,
			'active'    => $this->active,
		];
	}
}
