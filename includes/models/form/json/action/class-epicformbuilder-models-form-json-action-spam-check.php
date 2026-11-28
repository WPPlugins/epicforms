<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-models-form-json-action.php';

/**
 * Class Json Action Spam Check (since 1.5.0).
 *
 * A form's opt-in to the site's spam check. It holds no keys: the service,
 * site key, secret and score are the site's, in Settings → Spam protection
 * (Epicformbuilder_Services_Spam_Check_Keys). Its only setting is the text
 * the public form shows while the check runs.
 *
 * @package Form\Actions
 */
class Epicformbuilder_Models_Form_Json_Action_Spam_Check extends Epicformbuilder_Models_Form_Json_Action {

	/**
	 * Shown while the hidden check runs at Submit.
	 *
	 * @var string
	 */
	public string $message = 'Checking for spam…';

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
				'message' => $this->message,
			]
		);
	}
}
