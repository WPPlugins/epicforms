<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Class Json Layout.
 *
 * @package Epicformbuilder\Models\Form\Json\Layout
 */


require_once __DIR__ . '/class-epicformbuilder-models-form-json-part.php';

/**
 * Class Json Layout.
 *
 * Represents a layout structure.
 * @IMPORTANT: do not change any property names, since providing other \
 *             names will break react-grid-layout frontend component
 *
 * @property string $i    Id.
 * @property int    $x    X.
 * @property int    $y    Y.
 * @property int    $w    Width.
 * @property int    $h    Height.
 * @property int    $minH Min height.
 */
class Epicformbuilder_Models_Form_Json_Layout implements Epicformbuilder_Models_Form_Json_Part {

	/**
	 * Id.
	 *
	 * @var string
	 */
	public string $i;

	/**
	 * X coordinate on a grid.
	 *
	 * @var int
	 */
	public int $x;

	/**
	 * Y coordinate on a grid.
	 *
	 * @var int
	 */
	public int $y;

	/**
	 * Component's Width on a grid.
	 *
	 * @var int
	 */
	public int $w;

	/**
	 * Component's Height on a grid.
	 *
	 * @var int
	 */
	public int $h;

	/**
	 * Min component's height.
	 *
	 * @var int
	 */
	public int $min_h;

	/**
	 * Frontend application uses SnakeCase variable notations,
	 * so we must use JsonSerializable to prepare proper variable names for it.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return [
			'i'    => $this->i,
			'x'    => $this->x,
			'y'    => $this->y,
			'w'    => $this->w,
			'h'    => $this->h,
			'minH' => $this->min_h,
		];
	}
}
