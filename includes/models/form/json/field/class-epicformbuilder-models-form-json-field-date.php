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
 * Class Json Field Date.
 *
 * Represents a date field structure.
 *
 * @property string $format Date format.
 * @property bool   $limit  Limit date range.
 * @property string $from   From date.
 * @property string $to     To date.
 */
class Epicformbuilder_Models_Form_Json_Field_Date extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Date format.
	 *
	 * @var string
	 */
	public string $format = '';

	/**
	 * Limit date range.
	 *
	 * @var bool
	 */
	public bool $limit = false;

	/**
	 * From date.
	 *
	 * @var string
	 */
	public string $from = '';

	/**
	 * To date.
	 *
	 * @var string
	 */
	public string $to = '';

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
				'limit'  => $this->limit,
				'from'   => $this->from,
				'to'     => $this->to,
			]
		);
	}
}
