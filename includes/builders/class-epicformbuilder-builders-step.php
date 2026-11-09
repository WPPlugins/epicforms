<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-builder.php';
require_once __DIR__ . '/class-epicformbuilder-builders-form-field.php';
require_once __DIR__ . '/class-epicformbuilder-builders-form-layout.php';
require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-part.php';
require_once __DIR__ . '/../models/form/json/field/class-epicformbuilder-models-form-json-field-generic.php';

class Epicformbuilder_Builders_Step implements Epicformbuilder_Builder {

	private Epicformbuilder_Models_Form_Json_Part $step;

	private Epicformbuilder_Builders_Form_Field $field_builder;

	private Epicformbuilder_Builders_Form_Layout $layout_builder;

	// phpcs:disable
	private const FIELD_CLASS_MAP = array(
		Epicformbuilder_Models_Form_Json_Field::TYPE_PHONE     => Epicformbuilder_Models_Form_Json_Field_Phone::class,
		Epicformbuilder_Models_Form_Json_Field::TYPE_CHECKBOX  => Epicformbuilder_Models_Form_Json_Field_Checkbox::class,
		Epicformbuilder_Models_Form_Json_Field::TYPE_RADIO     => Epicformbuilder_Models_Form_Json_Field_Radio::class,
		Epicformbuilder_Models_Form_Json_Field::TYPE_SELECT    => Epicformbuilder_Models_Form_Json_Field_Select::class,
		Epicformbuilder_Models_Form_Json_Field::TYPE_CONSENT   => Epicformbuilder_Models_Form_Json_Field_Consent::class,
		Epicformbuilder_Models_Form_Json_Field::TYPE_DATE      => Epicformbuilder_Models_Form_Json_Field_Date::class,
		Epicformbuilder_Models_Form_Json_Field::TYPE_TIME      => Epicformbuilder_Models_Form_Json_Field_Time::class,
		Epicformbuilder_Models_Form_Json_Field::TYPE_COUNTRY   => Epicformbuilder_Models_Form_Json_Field_Country::class,
		Epicformbuilder_Models_Form_Json_Field::TYPE_STATE     => Epicformbuilder_Models_Form_Json_Field_State::class,
		Epicformbuilder_Models_Form_Json_Field::TYPE_FREE_TEXT => Epicformbuilder_Models_Form_Json_Field_FreeText::class,
		Epicformbuilder_Models_Form_Json_Field::TYPE_PARAGRAPH => Epicformbuilder_Models_Form_Json_Field_Paragraph::class,
		Epicformbuilder_Models_Form_Json_Field::TYPE_FILE      => Epicformbuilder_Models_Form_Json_Field_File_Upload::class,
	);
	// phpcs:enable

	/** Core components that use the base model through the builder. */
	private const CORE_BASE_COMPONENTS = [
		Epicformbuilder_Models_Form_Json_Field::TYPE_TITLE,
		Epicformbuilder_Models_Form_Json_Field::TYPE_SUBTITLE,
		Epicformbuilder_Models_Form_Json_Field::TYPE_BLANK,
		Epicformbuilder_Models_Form_Json_Field::TYPE_TEXT,
		Epicformbuilder_Models_Form_Json_Field::TYPE_EMAIL,
		Epicformbuilder_Models_Form_Json_Field::TYPE_SUBMIT,
		Epicformbuilder_Models_Form_Json_Field::TYPE_FULL_NAME,
		Epicformbuilder_Models_Form_Json_Field::TYPE_FIRST_NAME,
		Epicformbuilder_Models_Form_Json_Field::TYPE_LAST_NAME,
		Epicformbuilder_Models_Form_Json_Field::TYPE_ADDRESS_1,
		Epicformbuilder_Models_Form_Json_Field::TYPE_ADDRESS_2,
		Epicformbuilder_Models_Form_Json_Field::TYPE_CITY,
		Epicformbuilder_Models_Form_Json_Field::TYPE_POST_CODE,
	];

	public function __construct( Epicformbuilder_Builders_Form_Field $field_builder, Epicformbuilder_Builders_Form_Layout $layout_builder ) {
		$this->field_builder  = $field_builder;
		$this->layout_builder = $layout_builder;
	}

	public function create( string $type = Epicformbuilder_Models_Form_Json_Step::class ): Epicformbuilder_Builder {
		$this->step = new $type();
		return $this;
	}

	public function with_fields( array $data = [] ) {
		/**
		 * Filters the component => model class map used to hydrate form fields.
		 * Add-ons register the model for each component they provide.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string> $models Component name => class name.
		 */
		$models = (array) apply_filters( 'epicforms_field_models', self::FIELD_CLASS_MAP );

		foreach ( $data as $field_data ) {
			$component = (string) ( $field_data['component'] ?? '' );
			$class     = $models[ $component ] ?? null;

			if ( null !== $class && class_exists( $class ) ) {
				$field = $this->build( $this->field_builder->create( $class ), $field_data );
			} elseif ( in_array( $component, self::CORE_BASE_COMPONENTS, true ) ) {
				$field = $this->build( $this->field_builder->create(), $field_data );
			} else {
				$field = Epicformbuilder_Models_Form_Json_Field_Generic::from_array( $field_data );
			}

			$this->step->fields[] = $field;
		}
		return $this;
	}

	public function with_layout( array $data = [] ): Epicformbuilder_Builders_Step {
		foreach ( $data as $layout_data ) {
			$layout               = $this->build( $this->layout_builder->create(), $layout_data );
			$this->step->layout[] = $layout;
		}
		return $this;
	}

	private function build( Epicformbuilder_Builder $builder, array $data = [] ): Epicformbuilder_Models_Form_Json_Part {
		foreach ( $data as $key => $value ) {
			$method_name = 'with_' . strtolower( Epicformbuilder_Builders_Abstract::convert_key_to_snake_case( $key ) );
			$builder->{$method_name}( $value );
		}
		return $builder->get();
	}

	/** @return Epicformbuilder_Models_Form_Json_Part|Epicformbuilder_Models_Form_Json_Step */
	public function get(): Epicformbuilder_Models_Form_Json_Part {
		return $this->step;
	}

	/**
	 * @param string $name
	 * @param array $arguments
	 * @return $this
	 * @throws Exception
	 */
	public function __call( string $name, array $arguments ): Epicformbuilder_Builders_Step {
		$property_name = strtolower( str_replace( 'with_', '', $name ) );
		if ( ! property_exists( $this->step, $property_name ) ) {
			throw new Exception( 'No such ' . esc_html( get_class( $this->step ) ) . ' property as: ' . esc_html( $property_name ) );
		}
		if ( 0 === sizeof( $arguments ) ) {
			throw new Exception( esc_html( get_class( $this->step ) ) . ' property ' . esc_html( $property_name ) . ' must have value to set.' );
		}
		$this->step->{$property_name} = $arguments[0];
		return $this;
	}
}
