<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-models-form-json-field.php';

/**
 * Class Json Field Generic.
 *
 * A field whose component has no model in core (it belongs to an add-on,
 * active or not). Keeps the stored data verbatim so saving the form never
 * drops add-on properties.
 *
 * @package Form\Fields
 */
class Epicformbuilder_Models_Form_Json_Field_Generic extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Field data exactly as stored.
	 *
	 * @var array
	 */
	private array $raw = [];

	/**
	 * Builds a generic field straight from its raw stored array, bypassing
	 * the builder so unknown add-on keys are never rejected.
	 *
	 * @param array $data Raw field data as stored in the form JSON.
	 * @return self
	 */
	public static function from_array( array $data ): self {
		$field      = new self();
		$field->raw = $data;

		foreach ( [ 'id', 'component', 'label', 'placeholder', 'hint', 'tag' ] as $key ) {
			if ( isset( $data[ $key ] ) && is_string( $data[ $key ] ) ) {
				$field->{$key} = $data[ $key ];
			}
		}
		foreach (
			[
				'showLabel' => 'show_label',
				'showHint'  => 'show_hint',
				'required'  => 'required',
			] as $key => $prop
		) {
			if ( isset( $data[ $key ] ) ) {
				$field->{$prop} = (bool) $data[ $key ];
			}
		}
		foreach (
			[
				'errorEmptyData' => 'error_empty_data',
				'errorWrongData' => 'error_wrong_data',
			] as $key => $prop
		) {
			if ( isset( $data[ $key ] ) && is_string( $data[ $key ] ) ) {
				$field->{$prop} = $data[ $key ];
			}
		}

		return $field;
	}

	/**
	 * Converts a snake_case name to camelCase.
	 *
	 * @param string $name Snake case property name.
	 * @return string
	 */
	private static function camel( string $name ): string {
		return lcfirst( str_replace( '_', '', ucwords( $name, '_' ) ) );
	}

	/**
	 * Reads a raw value by its snake_case or camelCase key.
	 *
	 * @param string $name Property name being read.
	 * @return mixed
	 */
	public function __get( string $name ) {
		return $this->raw[ $name ] ?? $this->raw[ self::camel( $name ) ] ?? null;
	}

	/**
	 * Whether a raw value exists for the given snake_case or camelCase key.
	 *
	 * @param string $name Property name being checked.
	 * @return bool
	 */
	public function __isset( string $name ): bool {
		return null !== $this->__get( $name );
	}

	/**
	 * Serialises the field, keeping every raw key the field was created from.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return array_merge( $this->raw, parent::jsonSerialize() );
	}
}
