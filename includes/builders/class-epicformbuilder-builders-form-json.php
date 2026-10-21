<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-builder.php';
require_once __DIR__ . '/../models/form/class-epicformbuilder-models-form-json.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-generic.php';

class Epicformbuilder_Builders_Form_Json implements Epicformbuilder_Builder {

	private Epicformbuilder_Models_Form_Json $json;

	private Epicformbuilder_Builders_Step $step_builder;

	private Epicformbuilder_Builders_Action $action_builder;

	private const ACTION_CLASS_MAP = [
		Epicformbuilder_Models_Form_Json_Action::TYPE_SUCCESS_MESSAGE    => Epicformbuilder_Models_Form_Json_Action_Success_Message::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_FAILURE_MESSAGE    => Epicformbuilder_Models_Form_Json_Action_Failure_Message::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_PROCESSING_MESSAGE => Epicformbuilder_Models_Form_Json_Action_Processing_Message::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_NOTIFICATION       => Epicformbuilder_Models_Form_Json_Action_Notification::class,
	];

	public function __construct( Epicformbuilder_Builders_Step $step_builder, Epicformbuilder_Builders_Action $action_builder ) {
		$this->step_builder   = $step_builder;
		$this->action_builder = $action_builder;
	}

	public function create( string $type = Epicformbuilder_Models_Form_Json::class ): Epicformbuilder_Builder {
		$this->json = new $type();
		return $this;
	}

	public function with_steps( array $data = [] ): Epicformbuilder_Builders_Form_Json {
		$this->json->steps = [];
		foreach ( $data as $step_data ) {
			$step                = $this->build( $this->step_builder->create(), $step_data );
			$this->json->steps[] = $step;
		}
		return $this;
	}

	public function with_actions( array $data = [] ): Epicformbuilder_Builders_Form_Json {
		/**
		 * Filters the component => model class map used to hydrate form actions.
		 * Add-ons register the model for each component they provide.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string> $models Component name => class name.
		 */
		$models = (array) apply_filters( 'epicforms_action_models', self::ACTION_CLASS_MAP );

		foreach ( $data as $action_data ) {
			$component = (string) ( $action_data['component'] ?? '' );
			$class     = $models[ $component ] ?? null;

			if ( null !== $class && class_exists( $class ) ) {
				$action = $this->build( $this->action_builder->create( $class ), $action_data );
			} else {
				$action = Epicformbuilder_Models_Form_Json_Action_Generic::from_array( $action_data );
			}

			$this->json->actions[] = $action;
		}
		return $this;
	}

	private function build( Epicformbuilder_Builder $builder, array $data = [] ): Epicformbuilder_Models_Form_Json_Part {
		foreach ( $data as $key => $value ) {
			$method_name = 'with_' . strtolower( Epicformbuilder_Builders_Abstract::convert_key_to_snake_case( $key ) );
			if ( Epicformbuilder_Builders_Form_Field::class === get_class( $builder ) && 'required' === $key ) {
				$value = new BoolIntType( $value );
			}
			$builder->{$method_name}( $value );
		}
		return $builder->get();
	}

	public function get() : Epicformbuilder_Models_Form_Json {
		return $this->json;
	}

	public function __call( string $name, array $arguments ): Epicformbuilder_Builders_Form_Json {
		$property_name = strtolower( str_replace( 'with_', '', $name ) );
		if ( ! property_exists( $this->json, $property_name ) ) {
			throw new Exception( 'No such ' . esc_html( get_class( $this->json ) ) . ' property as: ' . esc_html( $property_name ) );
		}
		if ( 0 === sizeof( $arguments ) ) {
			throw new Exception( esc_html( get_class( $this->json ) ) . ' property ' . esc_html( $property_name ) . ' must have value to set.' );
		}
		$this->json->{$property_name} = $arguments[0];
		return $this;
	}
}
