<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Epic Forms Builder plugin form templates
 *
 * @author Epic Solutions Limited
 * @version 1.0.0
 * @package Epic Forms Builder
 */
class Epicformbuilder_Templates_Form_Structure {
	/**
	 * Get form structure by template alias
	 *
	 * When core has no JSON file for the alias, the `epicforms_form_template`
	 * filter can supply the template (an add-on's own). It gets the same
	 * treatment as a core template: new field and action ids, layout `i`
	 * remapped, and `id`/`title`/`description` set. A template with no steps
	 * starts with one empty step.
	 *
	 * Every field needs an `id` and a layout item whose `i` names it; a field
	 * without either isn't shown. Only fields' and actions' own `id` and the
	 * layout `i` are remapped. Any other reference to a field id is kept as
	 * is (for example in `logic`, `pinned`, `addons`,
	 * `availability.person.emailField`, or field and action settings that
	 * name another field), so an add-on template must not refer to field ids
	 * anywhere else.
	 *
	 * @since 1.0.0
	 * @since 1.7.0 Add-ons can supply templates through `epicforms_form_template`.
	 *
	 * @param string $alias       Template alias.
	 * @param string $form_uid    Form unique identifier.
	 * @param string $title       Form title.
	 * @param string $description Form description.
	 *
	 * @return array An array representing the form structure.
	 */
	public static function get_form_structure_by_alias( string $alias, string $form_uid, string $title, string $description ): array {
		// Try to load from JSON template by alias. If not found/invalid, fallback to empty.
		$structure = self::load_form_structure_from_json( $alias, $form_uid, $title, $description );
		if ( ! empty( $structure ) ) {
			return $structure;
		}

		/**
		 * Lets an add-on supply a form template for an alias core doesn't have.
		 *
		 * @since 1.7.0
		 *
		 * @param array|null $template Form JSON (`steps`, `actions`, optional `logic`, `pinned`, `addons`), or null.
		 * @param string     $alias    Template alias.
		 */
		$template = apply_filters( 'epicforms_form_template', null, $alias );
		if ( is_array( $template ) ) {
			return self::regenerate_ids_and_apply_meta( $template, $form_uid, $title, $description );
		}

		return self::get_empty_form_structure( $form_uid, $title, $description );
	}

	/**
	 * Returns the structure for an empty form
	 *
	 * @since 1.0.0
	 *
	 * @param string $form_uid    Form unique identifier.
	 * @param string $title       Form title.
	 * @param string $description Form description.
	 *
	 * @return array An array representing the empty form structure.
	 */
	public static function get_empty_form_structure( string $form_uid, string $title, string $description ): array {
		return [
			'id'          => $form_uid,
			'title'       => $title,
			'description' => $description,
		];
	}

	/**
	 * Load form structure from JSON by alias and adapt it:
	 * - parse JSON to array
	 * - override title/description/id
	 * - regenerate all field/action IDs and update references in layout
	 *
	 * @param string $alias       Template alias.
	 * @param string $form_uid    Form unique identifier.
	 * @param string $title       Form title.
	 * @param string $description Form description.
	 * @return array
	 */
	private static function load_form_structure_from_json( string $alias, string $form_uid, string $title, string $description ): array {
		$alias_file = preg_replace( '/[^a-z0-9_-]/i', '', $alias );
		$template_path = __DIR__ . '/json/' . $alias_file . '.json';

		if ( ! is_readable( $template_path ) ) {
			return [];
		}

		$json = @file_get_contents( $template_path );
		if ( false === $json ) {
			return [];
		}

		$data = json_decode( $json, true );
		if ( ! is_array( $data ) ) {
			return [];
		}

		return self::regenerate_ids_and_apply_meta( $data, $form_uid, $title, $description );
	}

	/**
	 * Apply provided meta and regenerate IDs for all fields/actions; also updates layout references.
	 *
	 * @param array  $data        Parsed JSON form structure.
	 * @param string $form_uid    Target form UID.
	 * @param string $title       Target form title.
	 * @param string $description Target form description.
	 * @return array              Updated structure.
	 */
	private static function regenerate_ids_and_apply_meta( array $data, string $form_uid, string $title, string $description ): array {
		// Ensure keys exist. A filtered template may hold junk: drop anything that is not an array.
		$data['steps'] = isset( $data['steps'] ) && is_array( $data['steps'] ) ? array_values( array_filter( $data['steps'], 'is_array' ) ) : [];
		foreach ( $data['steps'] as $step_index => $step ) {
			foreach ( [ 'fields', 'layout' ] as $key ) {
				if ( ! array_key_exists( $key, $step ) ) {
					continue;
				}
				// A scalar list becomes an empty one, so the editor never meets a scalar.
				$data['steps'][ $step_index ][ $key ] = is_array( $step[ $key ] ) ? array_values( array_filter( $step[ $key ], 'is_array' ) ) : [];
			}
		}
		if ( empty( $data['steps'] ) ) {
			// The editor needs at least one step to add fields to.
			$data['steps'] = [
				[
					'title'       => '',
					'description' => '',
					'fields'      => [],
					'layout'      => [],
				],
			];
		}
		$data['actions'] = isset( $data['actions'] ) && is_array( $data['actions'] ) ? array_values( array_filter( $data['actions'], 'is_array' ) ) : [];

		// Override form metadata.
		$data['id']          = $form_uid;
		$data['title']       = $title;
		$data['description'] = $description;

		// Regenerate field IDs and keep a map to update layout references per step.
		foreach ( $data['steps'] as $step_index => $step ) {
			$field_id_map = [];

			if ( isset( $step['fields'] ) && is_array( $step['fields'] ) ) {
				foreach ( $step['fields'] as $i => $field ) {
					$old_id = isset( $field['id'] ) && ( is_int( $field['id'] ) || ( is_string( $field['id'] ) && '' !== $field['id'] ) ) ? (string) $field['id'] : null;
					$new_id = self::generate_uuid();
					if ( null !== $old_id ) {
						$field_id_map[ $old_id ] = $new_id;
					}
					$field['id'] = $new_id;
					$data['steps'][ $step_index ]['fields'][ $i ] = $field;
				}
			}

			// Update layout references.
			if ( isset( $step['layout'] ) && is_array( $step['layout'] ) && ! empty( $field_id_map ) ) {
				foreach ( $step['layout'] as $j => $grid_item ) {
					if ( isset( $grid_item['i'] ) && isset( $field_id_map[ $grid_item['i'] ] ) ) {
						$grid_item['i'] = $field_id_map[ $grid_item['i'] ];
						$data['steps'][ $step_index ]['layout'][ $j ] = $grid_item;
					}
				}
			}
		}

		// Regenerate action IDs.
		foreach ( $data['actions'] as $k => $action ) {
			$action['id'] = self::generate_uuid();
			$data['actions'][ $k ] = $action;
		}

		return $data;
	}

	/**
	 * Generate a RFC4122 UUID v4 string, preferring WordPress core if available.
	 *
	 * @return string
	 */
	private static function generate_uuid(): string {
		// Prefer WordPress core helper if present.
		if ( function_exists( 'wp_generate_uuid4' ) ) {
			return wp_generate_uuid4();
		}

		// Fallback: generate using random_bytes.
		$bytes = random_bytes( 16 );
		$bytes[6] = chr( ( ord( $bytes[6] ) & 0x0f ) | 0x40 ); // version 4.
		$bytes[8] = chr( ( ord( $bytes[8] ) & 0x3f ) | 0x80 ); // variant RFC4122.
		return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $bytes ), 4 ) );
	}
}
