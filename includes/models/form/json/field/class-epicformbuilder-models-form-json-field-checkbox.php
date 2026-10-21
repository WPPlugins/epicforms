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
 * Class Json Field Checkbox.
 *
 * Represents a checkbox field structure.
 *
 * @property bool   $show_other Show Other option is input field.
 * @property bool   $inline     Inline or a List.
 * @property array  $options    Options.
 * @property array  $defaults   Defaults.
 */
class Epicformbuilder_Models_Form_Json_Field_Checkbox extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Show Other option as input field.
	 *
	 * @var bool
	 */
	public bool $show_other = false;

	/**
	 * Display inline or as a list.
	 *
	 * @var bool
	 */
	public bool $inline = false;

	/**
	 * List of options.
	 *
	 * @var array
	 */
	public array $options = [];

	/**
	 * List of default options.
	 *
	 * @var array
	 */
	public array $defaults = [];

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
				'showOther' => $this->show_other,
				'inline'    => $this->inline,
				'options'   => $this->options,
				'defaults'  => $this->defaults,
			]
		);
	}
}
