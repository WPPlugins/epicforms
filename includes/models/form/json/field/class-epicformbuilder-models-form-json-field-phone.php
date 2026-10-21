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
 * Class Json Field Phone.
 *
 * Represents a phone field structure.
 *
 * @property string $mask               Mask.
 * @property string $mask_placeholder   Mask placeholder.
 * @property bool   $always_show_mask   Always show mask.
 */
class Epicformbuilder_Models_Form_Json_Field_Phone extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Mask.
	 *
	 * @var string
	 */
	public string $mask;

	/**
	 * Mask placeholder.
	 *
	 * @var string
	 */
	public string $mask_placeholder = '_';

	/**
	 * Always show mask.
	 *
	 * @var bool
	 */
	public bool $always_show_mask = true;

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
				'mask'               => $this->mask,
				'maskPlaceholder'    => $this->mask_placeholder,
				'alwaysShowMask'     => $this->always_show_mask,
			]
		);
	}
}
