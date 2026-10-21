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
 * Class Json Field Select.
 *
 * Represents a select field structure.
 *
 * @property bool   $show_placeholder Show placeholder.
 * @property array  $options          Options.
 * @property array  $defaults         Defaults.
 */
class Epicformbuilder_Models_Form_Json_Field_Select extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Either to show field placeholder or not.
	 *
	 * @var bool
	 */
	public bool $show_placeholder = false;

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
				'showPlaceholder' => $this->show_placeholder,
				'options'         => $this->options,
				'defaults'        => $this->defaults,
			]
		);
	}
}
