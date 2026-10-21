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
 * Class Json Field Confirm.
 *
 * Represents a Confirm field structure.
 *
 * @property string $legal   Legal.
 * @property string $confirm Confirm.
 */
class Epicformbuilder_Models_Form_Json_Field_Confirm extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Legal.
	 *
	 * @var string
	 */
	public string $legal = '';

	/**
	 * Confirm.
	 *
	 * @var string
	 */
	public string $confirm = '';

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
				'legal'   => $this->legal,
				'confirm' => $this->confirm,
			]
		);
	}
}
