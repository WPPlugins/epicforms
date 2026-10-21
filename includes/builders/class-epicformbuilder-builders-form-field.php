<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-builder.php';
require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-field.php';

$fields = glob( __DIR__ . '/../models/form/json/field/*.php', GLOB_NOSORT );
foreach ( $fields as $field ) {
	require_once $field;
}

class Epicformbuilder_Builders_Form_Field implements Epicformbuilder_Builder {

	private Epicformbuilder_Models_Form_Json_Field $field;

	public function create( string $type = Epicformbuilder_Models_Form_Json_Field::class ): Epicformbuilder_Builder {
		$this->field = new $type();
		return $this;
	}

	public function with_options( array $options = [] ) : Epicformbuilder_Builders_Form_Field {
		$this->field->options = $options;
		return $this;
	}

	public function with_defaults( array $defaults = [] ) : Epicformbuilder_Builders_Form_Field {
		$this->field->defaults = $defaults;
		return $this;
	}

	public function get() : Epicformbuilder_Models_Form_Json_Part {
		return $this->field;
	}

	/**
	 * @param string $name
	 * @param array $arguments
	 * @return $this
	 * @throws Exception
	 */
	public function __call( string $name, array $arguments ) : Epicformbuilder_Builders_Form_Field {
		$property_name = strtolower( str_replace( 'with_', '', $name ) );
		if ( ! property_exists( $this->field, $property_name ) ) {
			throw new Exception( 'No such ' . esc_html( get_class( $this->field ) ) . ' property as: ' . esc_html( $property_name ) );
		}
		if ( 0 === sizeof( $arguments ) ) {
			throw new Exception( esc_html( get_class( $this->field ) ) . ' property ' . esc_html( $property_name ) . ' must have value to set.' );
		}
		$this->field->{$property_name} = $arguments[0];
		return $this;
	}
}
