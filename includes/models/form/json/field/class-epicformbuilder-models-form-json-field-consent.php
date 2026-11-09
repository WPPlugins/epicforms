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
 * Class Json Field Consent.
 *
 * Represents a Consent field structure: legal text and one "I agree" checkbox.
 * Forms store it as the `Confirm` component (its original name), see
 * Epicformbuilder_Models_Form_Json_Field::TYPE_CONSENT.
 *
 * @since 1.2.0 Renamed from Epicformbuilder_Models_Form_Json_Field_Confirm.
 *
 * @property string $legal   Legal text shown above the checkbox.
 * @property string $confirm Checkbox text. Stored key, keep the name.
 */
class Epicformbuilder_Models_Form_Json_Field_Consent extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Legal.
	 *
	 * @var string
	 */
	public string $legal = '';

	/**
	 * Checkbox text (stored as `confirm`).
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
