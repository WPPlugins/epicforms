<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/class-epicformbuilder-models-forms.php';

abstract class Epicformbuilder_Builders_Abstract {

	protected Epicformbuilder_Models_Forms $form;

	private Epicformbuilder_Builders_Form_Json $builder;

	public function __construct( Epicformbuilder_Builders_Form_Json $builder ) {
		$this->builder = $builder;
	}

	public function with_json( array $data = [] ) {
		$this->builder->create();
		foreach ( $data as $key => $value ) {
			// A key from a newer core (e.g. after a rollback) is dropped, not
			// fatal: the form still opens; the newer data is lost on re-save.
			if ( ! $this->builder->accepts( (string) $key ) ) {
				continue;
			}
			$method_name = 'with_' . strtolower( $key );
			$this->builder->{$method_name}( $value );
		}
		$this->form->json = $this->builder->get();
		return $this;
	}

	/**
	 * @param string $name
	 * @param array  $arguments
	 * @return $this
	 * @throws Exception
	 */
	public function __call( string $name, array $arguments ) : Epicformbuilder_Builders_Abstract {
		$property_name = strtolower( str_replace( 'with_', '', $name ) );
		if ( ! property_exists( $this->form, $property_name ) ) {
			throw new Exception( 'No such ' . esc_html( get_class( $this->form ) ) . ' property as: ' . esc_html( $property_name ) );
		}
		if ( 0 === sizeof( $arguments ) ) {
			throw new Exception( esc_html( get_class( $this->form ) ) . ' property ' . esc_html( $property_name ) . ' must have value to set.' );
		}
		$this->form->{$property_name} = $arguments[0];
		return $this;
	}

	/**
	 * Convert a key to snake case.
	 *
	 * @param string $key The key to convert.
	 *
	 * @return ?string
	 */
	public static function convert_key_to_snake_case( string $key ): ?string {
		return preg_replace( '/[A-Z]/', '_$0', $key );
	}
}
