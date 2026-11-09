<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-models-form-json-action.php';

/**
 * Class Json Action Alert.
 *
 * What every instant submission alert (Telegram, Slack, Discord) has in
 * common: the message template. Empty means "the first few answers";
 * otherwise each `#tag` of a field is replaced by its answer, and
 * `#submission` by every answer. Each provider's subclass adds where the
 * alert goes. Those settings are secrets (a bot token, a webhook link):
 * the public form never gets them (see Epicformbuilder_Services_Alerts::for_public()).
 *
 * @since 1.2.0
 *
 * @package Form\Actions
 */
class Epicformbuilder_Models_Form_Json_Action_Alert extends Epicformbuilder_Models_Form_Json_Action {

	/**
	 * Provider slug. Empty on this base class, which no component maps to.
	 *
	 * @var string
	 */
	public const PROVIDER = '';

	/**
	 * Message template, plain text with `#tag` mentions. Empty: the first few answers.
	 *
	 * @var string
	 */
	public string $message = '';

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
