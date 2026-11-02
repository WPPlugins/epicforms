<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-models-form-json-part.php';

/**
 * One form-level pinned component: rendered outside the step grid, on every
 * step (e.g. an add-on's bar above the form). It never carries a visitor
 * value. Keeps every key it was given, like the generic action model; an
 * add-on subclasses it (via `epicforms_pinned_models`) to sanitize its own.
 */
class Epicformbuilder_Models_Form_Json_Pinned implements Epicformbuilder_Models_Form_Json_Part {

	/**
	 * Unique id within the form.
	 *
	 * @var string
	 */
	public string $id = '';

	/**
	 * Component name the add-on registered (e.g. its public/editor part).
	 *
	 * @var string
	 */
	public string $component = '';

	/**
	 * Every key the item was given, kept verbatim.
	 *
	 * @var array
	 */
	private array $raw = [];

	/**
	 * Builds the model from one pinned item of the form JSON.
	 *
	 * @param array $data One pinned item from the form JSON.
	 *
	 * @return static
	 */
	public static function from_array( array $data ): self {
		$item            = new static();
		$item->raw       = $data;
		$item->id        = isset( $data['id'] ) && is_string( $data['id'] ) ? $data['id'] : '';
		$item->component = isset( $data['component'] ) && is_string( $data['component'] ) ? $data['component'] : '';

		return $item;
	}

	/**
	 * Converts a snake_case PHP property name to the JSON's camelCase key.
	 *
	 * @param string $name Property name.
	 */
	private static function camel( string $name ): string {
		return lcfirst( str_replace( '_', '', ucwords( $name, '_' ) ) );
	}

	/**
	 * Reads a raw key by its snake_case or camelCase name.
	 *
	 * @param string $name Property name.
	 *
	 * @return mixed
	 */
	public function __get( string $name ) {
		return $this->raw[ $name ] ?? $this->raw[ self::camel( $name ) ] ?? null;
	}

	/**
	 * Whether a raw key is present and not null.
	 *
	 * @param string $name Property name.
	 */
	public function __isset( string $name ): bool {
		return null !== $this->__get( $name );
	}

	/**
	 * Every raw key, with the normalised id and component.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return array_merge(
			$this->raw,
			[
				'id'        => $this->id,
				'component' => $this->component,
			]
		);
	}
}
