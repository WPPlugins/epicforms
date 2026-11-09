<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-models-form-json-action-captcha.php';

/**
 * Class Json Action Captcha Recaptcha.
 *
 * Google reCAPTCHA v3: invisible, scores each visitor from 0.0 (a bot) to
 * 1.0. Stored as the `ReCaptchaV3` component with the JSON shape the Epic
 * Forms Pro module used (`siteKey`, `siteSecret`, `threshold`, `active`), so
 * forms saved with it keep their keys with no migration.
 *
 * Not named after the Pro model (Epicformbuilder_Models_Form_Json_Action_Recaptchav3):
 * Epic Forms Pro 1.2.0 and older declare that class themselves.
 *
 * @since 1.2.0
 *
 * @package Form\Actions
 */
class Epicformbuilder_Models_Form_Json_Action_Captcha_Recaptcha extends Epicformbuilder_Models_Form_Json_Action_Captcha {

	/**
	 * Provider slug.
	 *
	 * @var string
	 */
	public const PROVIDER = 'recaptcha';

	/**
	 * Lowest score that passes.
	 *
	 * @var float
	 */
	public float $threshold = 0.5;

	/**
	 * Frontend application uses SnakeCase variable notations,
	 * so we must use JsonSerializable to prepare proper variable names for it.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return array_merge(
			parent::jsonSerialize(),
			[
				'threshold' => $this->threshold,
			]
		);
	}
}
