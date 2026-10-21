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
 * Class Json Field Country.
 *
 * Represents a country field structure.
 *
 * @property bool   $show_placeholder Show placeholder.
 * @property array  $options          Options.
 * @property array  $defaults         Defaults.
 */
class Epicformbuilder_Models_Form_Json_Field_Country extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Show placeholder.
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
