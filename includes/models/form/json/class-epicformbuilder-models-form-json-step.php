<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Class Json Step.
 *
 * @package Epicformbuilder\Models\Form\Json\Step
 */


require_once __DIR__ . '/class-epicformbuilder-models-form-json-part.php';
require_once __DIR__ . '/class-epicformbuilder-models-form-json-field.php';
require_once __DIR__ . '/class-epicformbuilder-models-form-json-layout.php';

/**
 * Class Json Step.
 *
 * Represents a step structure.
 *
 * @property string $title       Title.
 * @property string $description Description.
 * @property array  $fields      Fields.
 * @property array  $layout      Layout.
 */
class Epicformbuilder_Models_Form_Json_Step implements Epicformbuilder_Models_Form_Json_Part {

	/**
	 * Title.
	 *
	 * @var string
	 */
	public string $title = '';

	/**
	 * Description.
	 *
	 * @var string
	 */
	public string $description = '';

	/**
	 * Fields.
	 *
	 * @var Epicformbuilder_Models_Form_Json_Field[]
	 */
	public array $fields = [];

	/**
	 * Layout.
	 *
	 * @var Epicformbuilder_Models_Form_Json_Layout[]
	 */
	public array $layout = [];

	/**
	 * Frontend application uses SnakeCase variable notations,
	 * so we must use JsonSerializable to prepare proper variable names for it.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return [
			'title'       => $this->title,
			'description' => $this->description,
			'fields'      => $this->fields,
			'layout'      => $this->layout,
		];
	}
}
