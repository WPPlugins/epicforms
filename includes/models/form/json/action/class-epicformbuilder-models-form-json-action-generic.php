<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-models-form-json-action.php';
require_once __DIR__ . '/../../../../builders/class-epicformbuilder-builders-opaque.php';

/**
 * Class Json Action Generic.
 *
 * An action whose component has no model in core (it belongs to an add-on,
 * active or not). Keeps the stored data verbatim so saving the form never
 * drops add-on properties.
 *
 * @package Form\Actions
 */
class Epicformbuilder_Models_Form_Json_Action_Generic extends Epicformbuilder_Models_Form_Json_Action {

	/**
	 * Action data exactly as stored.
	 *
	 * @var array
	 */
	private array $raw = [];

	/**
	 * Builds a generic action straight from its raw stored array, bypassing
	 * the builder so unknown add-on keys are never rejected.
	 *
	 * @param array $data Raw action data as stored in the form JSON.
	 * @return self
	 */
	public static function from_array( array $data ): self {
		$action      = new self();
		$action->raw = $data;

		/* The base action's id/component are untyped-uninitialised strings, so always assign them. */
		$action->id        = isset( $data['id'] ) && is_string( $data['id'] ) ? $data['id'] : '';
		$action->component = isset( $data['component'] ) && is_string( $data['component'] ) ? $data['component'] : '';

		foreach ( [ 'label', 'hook' ] as $key ) {
			if ( isset( $data[ $key ] ) && is_string( $data[ $key ] ) ) {
				$action->{$key} = $data[ $key ];
			}
		}
		if ( isset( $data['active'] ) ) {
			$action->active = (bool) $data['active'];
		}

		// Add-ons' settings are sanitized like on core's own actions.
		unset( $action->raw['addons'] );
		$action->addons = Epicformbuilder_Builders_Opaque::addons( $data['addons'] ?? [] );

		return $action;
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
	 * Serialises the action, keeping every raw key the action was created from.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return array_merge( $this->raw, parent::jsonSerialize() );
	}
}
