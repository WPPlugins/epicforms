<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-models-form-json-action-captcha.php';

/**
 * Class Json Action Captcha Hcaptcha.
 *
 * The hCaptcha check, stored as the `HCaptcha` component. Its checkbox shows on the
 * form; the visitor ticks it, and sometimes solves a picture challenge.
 *
 * @since 1.2.0
 *
 * @package Form\Actions
 */
class Epicformbuilder_Models_Form_Json_Action_Captcha_Hcaptcha extends Epicformbuilder_Models_Form_Json_Action_Captcha {

	/**
	 * Provider slug.
	 *
	 * @var string
	 */
	public const PROVIDER = 'hcaptcha';
}
