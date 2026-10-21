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
 * Class Json Field Paragraph.
 *
 * Represents a paragraph field structure.
 *
 * @property bool show_rich - show rich text editor or a simple one (plain textarea) flag.
 */
class Epicformbuilder_Models_Form_Json_Field_Paragraph extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Show rich text editor or a simple one (plain textarea) flag.
	 *
	 * @var bool
	 */
	public bool $show_rich = true;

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
				'showRich' => $this->show_rich,
			]
		);
	}
}
