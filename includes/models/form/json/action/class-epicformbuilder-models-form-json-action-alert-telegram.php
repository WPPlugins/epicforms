<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-models-form-json-action-alert.php';

/**
 * Class Json Action Alert Telegram.
 *
 * A Telegram message from the site owner's own bot, stored as the
 * `Telegram` component.
 *
 * @since 1.2.0
 *
 * @package Form\Actions
 */
class Epicformbuilder_Models_Form_Json_Action_Alert_Telegram extends Epicformbuilder_Models_Form_Json_Action_Alert {

	/**
	 * Provider slug.
	 *
	 * @var string
	 */
	public const PROVIDER = 'telegram';

	/**
	 * The bot's token from @BotFather. A secret: it controls the bot.
	 *
	 * @var string
	 */
	public string $bot_token = '';

	/**
	 * The chat the bot posts to: a numeric ID (groups and channels are
	 * negative) or a public channel's `@username`.
	 *
	 * @var string
	 */
	public string $chat_id = '';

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
				'botToken' => $this->bot_token,
				'chatId'   => $this->chat_id,
			]
		);
	}
}
