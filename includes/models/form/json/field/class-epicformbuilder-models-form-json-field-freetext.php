<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Class Json Field.
 *
 * @package Form\Fields
 */


/**
 * Class Json Field FreeText.
 *
 * Represents a free text field structure.
 *
 * @property string $text - text.
 */
class Epicformbuilder_Models_Form_Json_Field_FreeText extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Text.
	 *
	 * @var string
	 */
	public string $text = '';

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
				'text' => $this->text,
			]
		);
	}
}
