<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-builder.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-success-message.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-failure-message.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-processing-message.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-validation-message.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-announcement.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-notification.php';

class Epicformbuilder_Builders_Action implements Epicformbuilder_Builder {

	private Epicformbuilder_Models_Form_Json_Action $action;

	public function create( string $type = Epicformbuilder_Models_Form_Json_Action::class ): Epicformbuilder_Builder {
		$this->action = new $type();
		return $this;
	}

	/** @return Epicformbuilder_Models_Form_Json_Action */
	public function get(): Epicformbuilder_Models_Form_Json_Part {
		return $this->action;
	}

	/**
	 * @param string $name
	 * @param array $arguments
	 * @return $this
	 * @throws Exception
	 */
	public function __call( string $name, array $arguments ) {
		$property_name = strtolower( str_replace( 'with_', '', $name ) );
		if ( ! property_exists( $this->action, $property_name ) ) {
			throw new Exception( 'No such ' . esc_html( get_class( $this->action ) ) . ' property as: ' . esc_html( $property_name ) );
		}
		if ( 0 === sizeof( $arguments ) ) {
			throw new Exception( esc_html( get_class( $this->action ) ) . ' property ' . esc_html( $property_name ) . ' must have value to set.' );
		}
		$this->action->{$property_name} = $arguments[0];
		return $this;
	}
}
