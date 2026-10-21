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
require_once __DIR__ . '/../class-epicformbuilder-models-form-json-part.php';

/**
 * Class Json Action.
 *
 * Represents a validation message action.
 *
 * @property string $message Validation message.
 */
class Epicformbuilder_Models_Form_Json_Action_Validation_Message extends Epicformbuilder_Models_Form_Json_Action {
	/**
	 * Validation message.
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
