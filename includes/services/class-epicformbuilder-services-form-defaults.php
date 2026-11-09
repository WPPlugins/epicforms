<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a new component starts with when a form is built outside the
 * editor: the same properties and grid size the editor gives it.
 *
 * Core's defaults live in one JSON file the editor imports too
 * (src/admin/scenes/Editor/components/defaults.json). An add-on's
 * component takes its defaults from its AI catalog entry (`defaults`, see
 * Epicformbuilder_Services_AI_Catalog), or starts empty.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_Form_Defaults {

	/**
	 * The editor's defaults file, relative to the plugin folder.
	 */
	const FILE = 'src/admin/scenes/Editor/components/defaults.json';

	/**
	 * Row height (grid units of 5px) of a component without a size of its own.
	 */
	const HEIGHT = 27;

	/**
	 * Core's defaults, read once.
	 *
	 * @var array|null
	 */
	private static ?array $core = null;

	/**
	 * Core's defaults: component => { properties, layout? }.
	 *
	 * @return array
	 */
	public static function core(): array {
		if ( null === self::$core ) {
			$path = dirname( __DIR__, 2 ) . '/' . self::FILE;
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local plugin file.
			$json       = is_readable( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : null;
			self::$core = is_array( $json ) ? $json : [];
		}

		return self::$core;
	}

	/**
	 * A component's starting properties and row size.
	 *
	 * @param string $component Stored component name.
	 * @param array  $catalog   AI catalog (Epicformbuilder_Services_AI_Catalog::get()), for add-on components.
	 *
	 * @return array{properties: array, h: int, minH: int}
	 */
	public static function of( string $component, array $catalog = [] ): array {
		$entry = self::core()[ $component ] ?? ( $catalog['components'][ $component ]['defaults'] ?? [] );

		$properties = is_array( $entry['properties'] ?? null ) ? $entry['properties'] : [];
		$layout     = is_array( $entry['layout'] ?? null ) ? $entry['layout'] : [];

		$h   = is_int( $layout['h'] ?? null ) && $layout['h'] > 0 ? $layout['h'] : self::HEIGHT;
		$min = is_int( $layout['minH'] ?? null ) && $layout['minH'] > 0 ? $layout['minH'] : $h;
		$h   = max( $h, $min );

		unset( $properties['id'], $properties['component'] );

		return [
			'properties' => $properties,
			'h'          => $h,
			'minH'       => $min,
		];
	}
}
