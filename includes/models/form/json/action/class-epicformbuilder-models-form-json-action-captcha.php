<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-models-form-json-action.php';

/**
 * Class Json Action Captcha.
 *
 * What every spam protection check (a captcha) a form can carry has in
 * common: the provider's public site key, which the public form uses, and
 * its secret key, which only the server uses. `siteSecret` matches the
 * public form's credential pattern, so it never reaches visitors.
 *
 * Core verifies a captcha only when it is hydrated with one of core's
 * provider models (or a subclass of one). An add-on that maps a captcha
 * component to its own class through `epicforms_action_models` owns that
 * component instead (see Epicformbuilder_Services_Captcha).
 *
 * @since 1.2.0
 *
 * @package Form\Actions
 */
class Epicformbuilder_Models_Form_Json_Action_Captcha extends Epicformbuilder_Models_Form_Json_Action {

	/**
	 * Provider slug, also the spam reason for a visitor the provider
	 * failed. Empty on this base class, which no component maps to.
	 *
	 * @var string
	 */
	public const PROVIDER = '';

	/**
	 * The provider's public site key.
	 *
	 * @var string
	 */
	public string $site_key = '';

	/**
	 * The provider's secret key. Server side only.
	 *
	 * @var string
	 */
	public string $site_secret = '';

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
				'siteKey'    => $this->site_key,
				'siteSecret' => $this->site_secret,
			]
		);
	}
}
