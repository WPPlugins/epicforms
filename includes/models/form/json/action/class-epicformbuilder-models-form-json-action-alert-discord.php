<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-models-form-json-action-alert.php';

/**
 * Class Json Action Alert Discord.
 *
 * A message posted to a Discord channel through the site owner's own
 * webhook, stored as the `Discord` component.
 *
 * @since 1.2.0
 *
 * @package Form\Actions
 */
class Epicformbuilder_Models_Form_Json_Action_Alert_Discord extends Epicformbuilder_Models_Form_Json_Action_Alert {

	/**
	 * Provider slug.
	 *
	 * @var string
	 */
	public const PROVIDER = 'discord';

	/**
	 * The webhook link. A secret: anyone who has it can post to the channel.
	 *
	 * @var string
	 */
	public string $webhook_url = '';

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
				'webhookUrl' => $this->webhook_url,
			]
		);
	}
}
