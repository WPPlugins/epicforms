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
 * Class Json Field State.
 *
 * Represents a state field structure.
 *
 * @property bool   $show_placeholder Show placeholder.
 * @property bool   $show_select      Show select.
 * @property bool   $fixed            Fixed.
 * @property string $source           Source.
 * @property array  $options          Options.
 * @property array  $defaults         Defaults.
 */
class Epicformbuilder_Models_Form_Json_Field_State extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Either to show field placeholder or not.
	 *
	 * @var bool
	 */
	public bool $show_placeholder = true;

	/**
	 * Show State as a Text field or a Select one.
	 *
	 * @var bool
	 */
	public bool $show_select = false;

	/**
	 * Show State as a Select of Regions for
	 * a single specified Country from the list or
	 * act depending on the Country selected from
	 * a source Country.
	 *
	 * @var bool
	 */
	public bool $fixed = true;

	/**
	 * Companion property to $fixed=FALSE, stores data tag of a Country.
	 *
	 * @var string
	 */
	public string $source = '';

	/**
	 * List of States for a Country.
	 *
	 * @var array
	 */
	public array $options = [];

	/**
	 * List of default States for a Country.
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
				'showSelect'      => $this->show_select,
				'fixed'           => $this->fixed,
				'source'          => $this->source,
				'options'         => $this->options,
				'defaults'        => $this->defaults,
			]
		);
	}
}
