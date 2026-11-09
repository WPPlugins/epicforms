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
 * @property string $mask Mask.
 */
class Epicformbuilder_Models_Form_Json_Field_Phone extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Mask.
	 *
	 * @var string
	 */
	public string $mask;

	/**
	 * Retired (#373): never had an editor control and the public form
	 * ignores it. Forms saved before 1.1.1 still carry the key, and loading
	 * rejects unknown keys, so it is accepted here and never sent out.
	 *
	 * @var mixed
	 */
	public $mask_placeholder = null;

	/**
	 * Retired (#373), as $mask_placeholder.
	 *
	 * @var mixed
	 */
	public $always_show_mask = null;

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
				'mask' => $this->mask,
			]
		);
	}
}
