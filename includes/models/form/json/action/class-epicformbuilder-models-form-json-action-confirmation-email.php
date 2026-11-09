<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Class Json Action.
 *
 * @package Form\Actions
 */

require_once __DIR__ . '/class-epicformbuilder-models-form-json-action-announcement.php';

/**
 * Class Json Action Confirmation Email.
 *
 * A confirmation email to the person who filled in the form, sent to the
 * address they entered in one of the form's Email fields. Stored with the
 * component name `Autoresponder` (Action::TYPE_CONFIRMATION_EMAIL), with the
 * same JSON shape the Epic Forms Pro Autoresponder used, so forms saved with
 * it keep working.
 *
 * `to` holds the data tag of the Email field to reply to, not an address.
 * `from`, `subject` and `body` are inherited from
 * Epicformbuilder_Models_Form_Json_Action_Announcement.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Models_Form_Json_Action_Confirmation_Email extends Epicformbuilder_Models_Form_Json_Action_Announcement {

	/**
	 * Delay in seconds. Kept so stored forms round-trip; never used for sending.
	 *
	 * @var int
	 */
	public int $delay = 0;

	/**
	 * `Reply-To` email address.
	 *
	 * @var string
	 */
	public string $reply_to = '';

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
				'replyTo' => $this->reply_to,
				'delay'   => $this->delay,
			]
		);
	}
}
