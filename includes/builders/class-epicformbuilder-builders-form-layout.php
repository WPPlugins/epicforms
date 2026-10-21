<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Epicformbuilder_Builders_Form_Layout implements Epicformbuilder_Builder {

	private Epicformbuilder_Models_Form_Json_Layout $layout;

	public function create( string $type = Epicformbuilder_Models_Form_Json_Layout::class ) : Epicformbuilder_Builder {
		$this->layout = new $type();
		return $this;
	}

	public function get() {
		return $this->layout;
	}

	/**
	 * @param string $name
	 * @param array $arguments
	 * @return $this
	 * @throws Exception
	 */
	public function __call( string $name, array $arguments ) : Epicformbuilder_Builders_Form_Layout {
		$property_name = strtolower( str_replace( 'with_', '', $name ) );
		if ( ! property_exists( $this->layout, $property_name ) ) {
			throw new Exception( 'No such ' . esc_html( get_class( $this->layout ) ) . ' property as: ' . esc_html( $property_name ) );
		}
		if ( 0 === sizeof( $arguments ) ) {
			throw new Exception( esc_html( get_class( $this->layout ) ) . ' property ' . esc_html( $property_name ) . ' must have value to set.' );
		}
		$this->layout->{$property_name} = $arguments[0];
		return $this;
	}
}
