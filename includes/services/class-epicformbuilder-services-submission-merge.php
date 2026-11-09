<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/class-epicformbuilder-models-merge-result.php';
require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-field.php';

/**
 * Combines what the visitor typed with what the server established.
 *
 * The visitor is the source for values only they can know. For anything the
 * server confirmed for itself — an uploaded object, a captured payment — the
 * request body is discarded and the recorded value used instead.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Submission_Merge {

	/**
	 * A field holding exactly one attested value.
	 *
	 * @var string
	 */
	public const SINGLE = 'single';

	/**
	 * A field holding any number of attested items.
	 *
	 * @var string
	 */
	public const MULTI = 'multi';

	/**
	 * The reserved top-level submission key under which upload locators are
	 * kept.
	 *
	 * Prefixed so it cannot collide with a form field id. Field values
	 * themselves are never changed by this — every reader that expects
	 * `$submission->json[ $field_id ]` in its original shape (the renderer,
	 * the CSV export, every addon) keeps seeing exactly that. Locators live
	 * only under `$json[ self::META_KEY ][ $field_id ][ $item_id ]`, one
	 * sidecar entry per recorded item whose meta named a `storage` and a
	 * `locator`, keyed by that item's `value['id']` — the same identity
	 * `select()` matches items by. Each entry is
	 * `[ 'storage' => backend id, 'locator' => array ]` (since 1.2.0).
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public const META_KEY = '__epicforms_meta';

	/**
	 * The component types whose values the server establishes, after add-ons
	 * had their say. Core's own File field is always a MULTI one unless an
	 * add-on removes it.
	 *
	 * @since 1.2.0
	 *
	 * @return array component type => self::SINGLE | self::MULTI.
	 */
	public static function attesting_components(): array {
		/**
		 * Filters which component types produce values the server establishes.
		 *
		 * Core needs this to know a field's client-supplied value must be
		 * ignored even when nothing was recorded — otherwise omitting the
		 * record would be enough to fall back to a value the visitor chose.
		 * Core's File field is in the list from the start (since 1.2.0).
		 *
		 * @since 1.0.0
		 *
		 * @param array $types component type => self::SINGLE | self::MULTI.
		 */
		return (array) apply_filters(
			'epicforms_attesting_components',
			[ Epicformbuilder_Models_Form_Json_Field::TYPE_FILE => self::MULTI ]
		);
	}

	/**
	 * Merges a client payload with recorded values.
	 *
	 * @since 1.0.0
	 *
	 * @param array                       $client_json Decoded request body.
	 * @param array                       $pending     Output of Epicformbuilder_Services_Pending_Values::get().
	 * @param Epicformbuilder_Models_Form $form        The form being submitted.
	 *
	 * @return Epicformbuilder_Models_Merge_Result|WP_Error
	 */
	public static function merge( array $client_json, array $pending, Epicformbuilder_Models_Form $form ) {
		$attesting = self::attesting_components();

		$json      = [];
		$released  = [];
		$locators  = [];
		$field_ids = self::fields( $form );

		foreach ( $field_ids as $field_id => $component ) {
			$recorded = isset( $pending[ $field_id ] ) ? $pending[ $field_id ] : [];

			if ( ! isset( $attesting[ $component ] ) ) {
				// Layout components (Title, Subtitle, Blank, FreeText, Steps,
				// Submit, Total, ...) never carry a visitor value — there is
				// nothing for the client to legitimately report. Keeping
				// whatever the client posts here would let a crafted request
				// store a forged value (e.g. a fake "PAID" total) under a
				// field no addon attests, which the dashboard would then
				// render.
				$is_layout_field = in_array( $component, Epicformbuilder_Models_Form_Json_Field::LAYOUT_FIELDS, true );

				if ( ! $is_layout_field && array_key_exists( $field_id, $client_json ) ) {
					$json[ $field_id ] = $client_json[ $field_id ];
				}

				// The component no longer attests (e.g. its addon was
				// deactivated mid-visit), but rows recorded while it did are
				// still here. consume() deletes every pending row for this
				// submission regardless of whether it was merged in, so a row
				// left off $released here is dropped with no release event —
				// the same permanent-orphan failure as the field-removed case
				// just below.
				foreach ( array_keys( $recorded ) as $item_key ) {
					$released[] = [
						'field_id' => $field_id,
						'item_key' => (string) $item_key,
					];
				}

				continue;
			}

			if ( self::MULTI === $attesting[ $component ] ) {
				$selection = self::select( $field_id, $client_json, $recorded );

				if ( is_wp_error( $selection ) ) {
					return $selection;
				}

				$json[ $field_id ] = $selection['kept'];
				$released          = array_merge( $released, $selection['released'] );

				if ( [] !== $selection['locators'] ) {
					$locators[ $field_id ] = $selection['locators'];
				}

				continue;
			}

			$single = array_values( $recorded );
			$keys   = array_keys( $recorded );

			$json[ $field_id ] = empty( $single ) ? null : $single[0]['value'];

			if ( ! empty( $single ) ) {
				$locator = self::locator_for( $single[0] );

				if ( null !== $locator ) {
					$locators[ $field_id ] = [ $locator['id'] => $locator['entry'] ];
				}
			}

			// A singleton field keeps only the first recorded row. Any surplus
			// (e.g. two orders created for the same payment field) is not part
			// of the submission and must be released, not silently dropped —
			// consume() deletes every remaining row for this submission with no
			// release event, which is how an item the server issued becomes
			// permanently unrecoverable (spec §7.2).
			foreach ( array_slice( $keys, 1 ) as $item_key ) {
				$released[] = [
					'field_id' => $field_id,
					'item_key' => (string) $item_key,
				];
			}
		}

		// A field the form no longer contains cannot be classified as
		// attesting or not, and the browser cannot meaningfully have kept
		// it — every pending row for it is released, never merged in.
		foreach ( $pending as $field_id => $items ) {
			if ( isset( $field_ids[ $field_id ] ) ) {
				continue;
			}

			foreach ( array_keys( $items ) as $item_key ) {
				$released[] = [
					'field_id' => (string) $field_id,
					'item_key' => (string) $item_key,
				];
			}
		}

		// Never emit an empty sidecar: its mere presence must mean "this
		// submission has at least one erasable upload," not just that the
		// merge code ran.
		if ( [] !== $locators ) {
			$json[ self::META_KEY ] = $locators;
		}

		return new Epicformbuilder_Models_Merge_Result( $json, $released );
	}

	/**
	 * Extracts a recorded item's storage locator, if it has one.
	 *
	 * An uploaded file lives in a storage backend (this site's own private
	 * folder, or an add-on's bucket), and removing or downloading it needs the
	 * backend id and its locator. Those are recorded on the pending row, which
	 * is consumed the moment the submission is created — so unless the
	 * locator is carried into the sidecar here, a completed submission's
	 * files can never be reached again.
	 *
	 * Field values themselves are never touched: an item without a storage
	 * locator contributes nothing, and one that has one still keeps its
	 * original `value` in `$json[ $field_id ]` — only a copy of the locator,
	 * keyed by the item's id, goes into the sidecar.
	 *
	 * @since 1.0.0
	 *
	 * @param array $item Recorded item, with 'value' and optionally 'meta'.
	 *
	 * @return array|null [ 'id' => string, 'entry' => [ 'storage' => string, 'locator' => array ] ], or null.
	 */
	private static function locator_for( array $item ): ?array {
		$meta  = $item['meta'] ?? [];
		$value = $item['value'] ?? null;
		$id    = ( is_array( $value ) && isset( $value['id'] ) && is_scalar( $value['id'] ) ) ? (string) $value['id'] : '';

		if ( '' === $id || ! is_array( $meta ) || ! isset( $meta['storage'], $meta['locator'] )
			|| ! is_string( $meta['storage'] ) || ! is_array( $meta['locator'] ) ) {
			return null;
		}

		return [
			'id'    => $id,
			'entry' => [
				'storage' => $meta['storage'],
				'locator' => $meta['locator'],
			],
		];
	}

	/**
	 * Narrows recorded items to those the visitor kept.
	 *
	 * Matching is by `value['id']` (since 1.2.0; the item key the server
	 * generated), so each pending item's id is unique within the field. A
	 * recorded row with no `id` can never be selected and is always released.
	 *
	 * @since 1.0.0
	 *
	 * @param string $field_id    Field being merged.
	 * @param array  $client_json Decoded request body.
	 * @param array  $recorded    Recorded items for this field.
	 *
	 * @return array|WP_Error [ 'kept' => array, 'released' => array, 'locators' => array ]
	 */
	private static function select( string $field_id, array $client_json, array $recorded ) {
		$claimed = isset( $client_json[ $field_id ] ) && is_array( $client_json[ $field_id ] )
			? $client_json[ $field_id ]
			: [];

		$by_id = [];

		foreach ( $recorded as $item_key => $row ) {
			if ( isset( $row['value']['id'] ) && is_scalar( $row['value']['id'] ) && '' !== (string) $row['value']['id'] ) {
				$by_id[ (string) $row['value']['id'] ] = $item_key;
			}
		}

		$kept      = [];
		$kept_keys = [];
		$locators  = [];

		foreach ( $claimed as $entry ) {
			$id = is_array( $entry ) && isset( $entry['id'] ) && is_scalar( $entry['id'] ) ? (string) $entry['id'] : '';

			if ( '' === $id || ! isset( $by_id[ $id ] ) ) {
				return new WP_Error(
					'epicforms_unknown_attested_item',
					__( 'This submission refers to a file the server did not store.', 'epicforms' ),
					[ 'status' => 422 ]
				);
			}

			$item_key = $by_id[ $id ];

			// Each recorded row may be claimed at most once: a client
			// repeating the same id in its selection must not multiply a
			// single server-established value into several copies of the
			// stored submission.
			if ( in_array( $item_key, $kept_keys, true ) ) {
				continue;
			}

			$kept[]      = $recorded[ $item_key ]['value'];
			$kept_keys[] = $item_key;

			// Locators are collected after the item is matched and kept, so
			// selection above always sees the raw recorded row — never a
			// value shape this method might otherwise have changed.
			$locator = self::locator_for( $recorded[ $item_key ] );

			if ( null !== $locator ) {
				$locators[ $locator['id'] ] = $locator['entry'];
			}
		}

		$released = [];

		foreach ( array_keys( $recorded ) as $item_key ) {
			if ( ! in_array( $item_key, $kept_keys, true ) ) {
				$released[] = [
					'field_id' => $field_id,
					'item_key' => (string) $item_key,
				];
			}
		}

		return [
			'kept'     => $kept,
			'released' => $released,
			'locators' => $locators,
		];
	}

	/**
	 * Maps every field in the form to its component type.
	 *
	 * @since 1.0.0
	 *
	 * @param Epicformbuilder_Models_Form $form Form.
	 *
	 * @return array field id => component type.
	 */
	private static function fields( Epicformbuilder_Models_Form $form ): array {
		$types = [];

		foreach ( (array) $form->json->steps as $step ) {
			foreach ( (array) $step->fields as $field ) {
				$types[ (string) $field->id ] = (string) $field->component;
			}
		}

		return $types;
	}
}
