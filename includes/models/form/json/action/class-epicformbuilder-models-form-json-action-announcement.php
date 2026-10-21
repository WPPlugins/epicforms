<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Class Json Action.
 *
 * @package Form\Actions
 */

require_once __DIR__ . '/../class-epicformbuilder-models-form-json-action.php';

/**
 * Class Json Action.
 *
 * Represents an announcement action.
 *
 * @property string $from    `From` email address.
 * @property string $to      `To` email address.
 * @property string $subject Email subject.
 * @property string $body    Email body.
 */
abstract class Epicformbuilder_Models_Form_Json_Action_Announcement extends Epicformbuilder_Models_Form_Json_Action {

	public string $from = '';

	public string $to = '';

	public string $subject = '';

	public string $body = '';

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
				'from'    => $this->from,
				'to'      => $this->to,
				'subject' => $this->subject,
				'body'    => $this->body,
			]
		);
	}
}
