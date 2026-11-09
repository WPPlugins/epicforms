<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-models-form-json-action-captcha.php';

/**
 * Class Json Action Captcha Turnstile.
 *
 * Cloudflare Turnstile, stored as the `Turnstile` component. Its widget
 * shows on the form and usually passes without the visitor doing anything.
 *
 * @since 1.2.0
 *
 * @package Form\Actions
 */
class Epicformbuilder_Models_Form_Json_Action_Captcha_Turnstile extends Epicformbuilder_Models_Form_Json_Action_Captcha {

	/**
	 * Provider slug.
	 *
	 * @var string
	 */
	public const PROVIDER = 'turnstile';
}
