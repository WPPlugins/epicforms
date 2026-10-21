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


require_once __DIR__ . '/../class-epicformbuilder-models-form-json-field.php';
require_once __DIR__ . '/../class-epicformbuilder-models-form-json-part.php';

/**
 * Class Json Field Time.
 *
 * Represents a time field structure.
 *
 * @property string $format Time format.
 */
class Epicformbuilder_Models_Form_Json_Field_Time extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Time format.
	 *
	 * @var string $format
	 */
	public string $format;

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
				'format' => $this->format,
			]
		);
	}
}
