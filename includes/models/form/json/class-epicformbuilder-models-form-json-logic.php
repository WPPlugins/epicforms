<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Class Json Logic.
 *
 * @package Epicformbuilder\Models\Form\Json\Logic
 */


require_once __DIR__ . '/class-epicformbuilder-models-form-json-part.php';

/**
 * Class Json Logic.
 *
 * Represents a logic structure.
 */
class Epicformbuilder_Models_Form_Json_Logic implements Epicformbuilder_Models_Form_Json_Part {

	/**
	 * Frontend application uses SnakeCase variable notations,
	 * so we must use JsonSerializable to prepare proper variable names for it.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return [];
	}
}
