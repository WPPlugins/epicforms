<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-services-ai-catalog.php';
require_once __DIR__ . '/class-epicformbuilder-services-ai-reply.php';
require_once __DIR__ . '/class-epicformbuilder-services-form-defaults.php';
require_once __DIR__ . '/class-epicformbuilder-services-alerts.php';
require_once __DIR__ . '/class-epicformbuilder-services-file-storage.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';

/**
 * Forms as AI agents see and change them (the Abilities API).
 *
 * An agent works in the AI Assistant's vocabulary: the components and
 * properties of the AI catalog (Epicformbuilder_Services_AI_Catalog), named
 * as the form JSON stores them. view() shows a form that way; build() turns
 * an agent's form (new, or changes to an existing one) into the form JSON
 * the editor saves:
 *  - a component with the `id` of one already on the form keeps everything
 *    it had (settings agents can't see, such as captcha secrets, alert
 *    tokens or an add-on's own settings) and gets the catalog properties
 *    sent; a component without one is new and starts with the editor's
 *    defaults (Epicformbuilder_Services_Form_Defaults);
 *  - the AI Assistant's form rules apply (one Submit button at the end,
 *    per-form limits, the multi-step rule: Epicformbuilder_Services_AI_Reply);
 *  - every step gets a grid layout: `rows` (field ids side by side, column
 *    widths out of 12) as sent, else the current rows with new fields placed
 *    where the field list puts them;
 *  - the three built-in messages are always there, and conditional logic
 *    of fields that are gone goes with them.
 * The result is hydrated through the form models before it is saved, so a
 * form an agent made opens in the editor like any other.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_Agent_Forms {

	/**
	 * Grid columns of a step.
	 */
	const GRID_COLUMNS = 12;

	/**
	 * Most steps of a form.
	 */
	const MAX_STEPS = 20;

	/**
	 * The messages every form has.
	 */
	const BUILT_INS = [ 'SuccessMessage', 'FailureMessage', 'ProcessingMessage' ];

	/**
	 * Catalog.
	 *
	 * @var array
	 */
	private array $catalog;

	/**
	 * The AI Assistant's form rules.
	 *
	 * @var Epicformbuilder_Services_AI_Reply
	 */
	private Epicformbuilder_Services_AI_Reply $rules;

	/**
	 * What the agent should hear about.
	 *
	 * @var string[]
	 */
	private array $warnings = [];

	/**
	 * Ids of the components this build added.
	 *
	 * @var array<string, true>
	 */
	private array $added = [];

	/**
	 * Builds the service.
	 *
	 * @param array|null $catalog Catalog; default Epicformbuilder_Services_AI_Catalog::get().
	 */
	public function __construct( ?array $catalog = null ) {
		$this->catalog = $catalog ?? Epicformbuilder_Services_AI_Catalog::get();
		$this->rules   = new Epicformbuilder_Services_AI_Reply( $this->catalog );
	}

	/**
	 * The catalog this service works with.
	 *
	 * @return array
	 */
	public function catalog(): array {
		return $this->catalog;
	}

	// ---------------------------------------------------------------------
	// Reading
	// ---------------------------------------------------------------------

	/**
	 * A stored form as agents see it: each component's id, component name and
	 * catalog properties (no secrets, nothing agents can't set), fields in
	 * the order they show, each step's `rows`.
	 *
	 * @param array $json Stored form JSON.
	 *
	 * @return array
	 */
	public function view( array $json ): array {
		$steps = [];

		foreach ( self::list_of( $json['steps'] ?? [] ) as $step ) {
			$fields = [];

			foreach ( self::list_of( $step['fields'] ?? [] ) as $field ) {
				$fields[ (string) ( $field['id'] ?? '' ) ] = $this->view_component( $field );
			}

			$rows  = self::rows_of( self::list_of( $step['layout'] ?? [] ), array_keys( $fields ) );
			$order = array_merge( ...array_merge( [ [] ], array_column( $rows, 'fields' ) ) );

			$steps[] = [
				'title'       => (string) ( $step['title'] ?? '' ),
				'description' => (string) ( $step['description'] ?? '' ),
				'fields'      => array_values( array_map( static fn( $id ) => $fields[ $id ], $order ) ),
				'rows'        => $rows,
			];
		}

		$view = [
			'id'          => (string) ( $json['id'] ?? '' ),
			'title'       => (string) ( $json['title'] ?? '' ),
			'description' => (string) ( $json['description'] ?? '' ),
			'steps'       => $steps,
			'actions'     => array_map( [ $this, 'view_component' ], self::list_of( $json['actions'] ?? [] ) ),
			'pinned'      => array_map( [ $this, 'view_component' ], self::list_of( $json['pinned'] ?? [] ) ),
			'tracking'    => Epicformbuilder_Models_Form_Json_Tracking::sanitize( $json['tracking'] ?? [] ),
			'logicRules'  => count( self::list_of( $json['logic'] ?? [] ) ),
		];

		return $view;
	}

	/**
	 * One component as agents see it.
	 *
	 * @param array $item Stored component.
	 *
	 * @return array
	 */
	private function view_component( array $item ): array {
		$component = (string) ( $item['component'] ?? '' );
		$out       = [
			'id'        => (string) ( $item['id'] ?? '' ),
			'component' => $component,
		];

		foreach ( array_keys( $this->catalog['components'][ $component ]['props'] ?? [] ) as $prop ) {
			if ( ! array_key_exists( $prop, $item ) ) {
				continue;
			}

			$value = $item[ $prop ];

			if ( 'body' === $prop && is_string( $value ) ) {
				$value = self::unmention( $value );
			} elseif ( 'to' === $prop && 'Autoresponder' === $component && is_string( $value ) && '' !== $value ) {
				$value = '#' . $value;
			}

			$out[ $prop ] = $value;
		}

		return $out;
	}

	/**
	 * A step's layout as rows: field ids left to right, and their widths.
	 * Fields the layout misses get a row each at the end.
	 *
	 * @param array    $layout Layout items.
	 * @param string[] $ids    The step's field ids.
	 *
	 * @return array<int, array{fields: string[], widths: int[]}>
	 */
	private static function rows_of( array $layout, array $ids ): array {
		$items = array_values(
			array_filter(
				$layout,
				static fn( $item ) => is_array( $item ) && in_array( (string) ( $item['i'] ?? '' ), $ids, true )
			)
		);

		usort(
			$items,
			static fn( $a, $b ) => [ (int) ( $a['y'] ?? 0 ), (int) ( $a['x'] ?? 0 ) ] <=> [ (int) ( $b['y'] ?? 0 ), (int) ( $b['x'] ?? 0 ) ]
		);

		$rows   = [];
		$placed = [];

		foreach ( $items as $item ) {
			$id = (string) $item['i'];

			if ( isset( $placed[ $id ] ) ) {
				continue;
			}

			$placed[ $id ] = true;
			$y             = (int) ( $item['y'] ?? 0 );

			if ( ! isset( $rows[ $y ] ) ) {
				$rows[ $y ] = [
					'fields' => [],
					'widths' => [],
				];
			}

			$rows[ $y ]['fields'][] = $id;
			$rows[ $y ]['widths'][] = max( 1, min( self::GRID_COLUMNS, (int) ( $item['w'] ?? self::GRID_COLUMNS ) ) );
		}

		$rows = array_values( $rows );

		foreach ( $ids as $id ) {
			if ( ! isset( $placed[ $id ] ) ) {
				$rows[] = [
					'fields' => [ $id ],
					'widths' => [ self::GRID_COLUMNS ],
				];
			}
		}

		return $rows;
	}

	// ---------------------------------------------------------------------
	// Building
	// ---------------------------------------------------------------------

	/**
	 * The form JSON to save from an agent's form.
	 *
	 * Top-level keys left out keep their current value (a new form starts
	 * with no fields, the built-in messages and default tracking).
	 *
	 * @param array      $input   Agent's form: title, description, steps, actions, pinned, tracking.
	 * @param array|null $current Stored form JSON, or null for a new form.
	 * @param string     $uid     Form UID.
	 *
	 * @return array{form: array, warnings: string[]}|WP_Error
	 */
	public function build( array $input, ?array $current, string $uid ) {
		$this->warnings = [];
		$this->added    = [];

		$current = $current ?? [
			'title'       => '',
			'description' => '',
			'steps'       => [],
			'actions'     => [],
			'logic'       => [],
			'pinned'      => [],
			'tracking'    => Epicformbuilder_Models_Form_Json_Tracking::DEFAULTS,
		];

		$existing = $this->index( $current );
		$used     = [];

		// Steps and their fields.
		$steps = [];

		if ( array_key_exists( 'steps', $input ) ) {
			$raw_steps = self::list_of( $input['steps'] );

			if ( count( $raw_steps ) > self::MAX_STEPS ) {
				/* translators: %d: number of steps. */
				return self::error( sprintf( __( 'A form can have at most %d steps.', 'epicforms' ), self::MAX_STEPS ) );
			}

			foreach ( $raw_steps as $s => $raw_step ) {
				if ( ! is_array( $raw_step ) ) {
					continue;
				}

				$fields = [];

				foreach ( self::list_of( $raw_step['fields'] ?? [] ) as $f => $raw ) {
					/* translators: 1: step number, 2: field number. */
					$item = $this->item( $raw, 'field', sprintf( __( 'Step %1$d, field %2$d', 'epicforms' ), $s + 1, $f + 1 ), $existing, $used );

					if ( is_wp_error( $item ) ) {
						return $item;
					}

					$fields[] = $item;
				}

				$steps[] = [
					'title'       => self::text( $raw_step['title'] ?? ( $current['steps'][ $s ]['title'] ?? '' ), 200 ),
					'description' => self::text( $raw_step['description'] ?? ( $current['steps'][ $s ]['description'] ?? '' ), 1000 ),
					'fields'      => $fields,
					'rows'        => isset( $raw_step['rows'] ) && is_array( $raw_step['rows'] ) ? $raw_step['rows'] : null,
					'source'      => $s,
				];
			}
		} else {
			foreach ( self::list_of( $current['steps'] ?? [] ) as $s => $step ) {
				foreach ( self::list_of( $step['fields'] ?? [] ) as $field ) {
					$used[ (string) ( $field['id'] ?? '' ) ] = true;
				}

				$steps[] = [
					'title'       => (string) ( $step['title'] ?? '' ),
					'description' => (string) ( $step['description'] ?? '' ),
					'fields'      => self::list_of( $step['fields'] ?? [] ),
					'rows'        => null,
					'source'      => $s,
				];
			}
		}

		// Actions, with the built-in messages always there.
		$actions = $this->components( $input, $current, 'actions', 'action', $existing, $used );

		if ( is_wp_error( $actions ) ) {
			return $actions;
		}

		$actions = $this->with_built_ins( $actions, $current );

		// Pinned components (multi-step navigation and other form-level parts).
		$pinned = $this->components( $input, $current, 'pinned', 'pinned', $existing, $used );

		if ( is_wp_error( $pinned ) ) {
			return $pinned;
		}

		// The AI Assistant's form rules.
		[ $steps, $actions, $pinned ] = $this->rules->form_rules( $steps, $actions, $pinned );
		$this->warnings               = array_merge( $this->warnings, $this->rules->warnings() );

		$answers = 0;

		foreach ( $steps as $step ) {
			foreach ( $step['fields'] as $field ) {
				$answers += 'Submit' === $field['component'] ? 0 : 1;
			}
		}

		if ( 0 === $answers ) {
			return self::error( __( 'A form needs at least one field besides the Submit button.', 'epicforms' ) );
		}

		// Components the rules added (a Submit button, a multi-step component) are new.
		foreach ( $steps as $s => $step ) {
			foreach ( $step['fields'] as $f => $field ) {
				$steps[ $s ]['fields'][ $f ] = $this->complete( $field, 'field' );
			}
		}

		foreach ( $pinned as $p => $item ) {
			$pinned[ $p ] = $this->complete( $item, 'pinned' );
		}

		$fields = array_merge( ...array_merge( [ [] ], array_column( $steps, 'fields' ) ) );
		$fields = $this->email_tags( $fields );
		$steps  = $this->with_fields( $steps, $fields );

		$actions = $this->action_rules( $actions, $fields );

		if ( is_wp_error( $actions ) ) {
			return $actions;
		}

		// Layout.
		$out_steps = [];

		foreach ( $steps as $step ) {
			$current_layout       = self::list_of( $current['steps'][ $step['source'] ?? -1 ]['layout'] ?? [] );
			[ $ordered, $layout ] = $this->layout( $step['fields'], $step['rows'] ?? null, $current_layout );

			$out_steps[] = [
				'title'       => $step['title'],
				'description' => $step['description'],
				'fields'      => $ordered,
				'layout'      => $layout,
			];
		}

		// Conditional logic of components that are gone goes with them.
		$ids   = array_column( array_merge( $fields, $actions, $pinned ), 'id' );
		$logic = array_values(
			array_filter(
				self::list_of( $current['logic'] ?? [] ),
				static fn( $entry ) => is_array( $entry ) && in_array( (string) ( $entry['target'] ?? '' ), $ids, true )
			)
		);

		$tracking = is_array( $current['tracking'] ?? null ) ? $current['tracking'] : [];

		if ( isset( $input['tracking'] ) && is_array( $input['tracking'] ) ) {
			$tracking = array_merge( $tracking, $input['tracking'] );
		}

		$title = array_key_exists( 'title', $input ) ? self::text( $input['title'], 200 ) : (string) ( $current['title'] ?? '' );

		$form = [
			'id'          => $uid,
			'title'       => '' !== $title ? $title : __( 'Untitled Form', 'epicforms' ),
			'description' => array_key_exists( 'description', $input ) ? self::text( $input['description'], 1000 ) : (string) ( $current['description'] ?? '' ),
			'steps'       => $out_steps,
			'actions'     => $actions,
			'logic'       => $logic,
			'pinned'      => $pinned,
			'tracking'    => Epicformbuilder_Models_Form_Json_Tracking::sanitize( $tracking ),
		];

		// The schedule and entry limits aren't in the agents' vocabulary: an update carries them over as they are.
		if ( is_array( $current['availability'] ?? null ) ) {
			$form['availability'] = Epicformbuilder_Models_Form_Json_Availability::sanitize( $current['availability'] );
		}

		// Add-ons' own form settings aren't in the agents' vocabulary either.
		if ( is_array( $current['addons'] ?? null ) ) {
			$form['addons'] = Epicformbuilder_Builders_Opaque::addons( $current['addons'] );
		}

		// Through the form models, as the draft update does: what doesn't hydrate isn't saved.
		try {
			$now   = gmdate( 'Y-m-d H:i:s' );
			$draft = ( new Epicformbuilder_Factories_Form() )->draft( $uid, (string) wp_json_encode( $form, JSON_UNESCAPED_SLASHES ), 0, $now, $now );
			$form  = json_decode( (string) wp_json_encode( $draft->json, JSON_UNESCAPED_SLASHES ), true );
		} catch ( Throwable $e ) {
			/* translators: %s: the problem. */
			return self::error( sprintf( __( 'The form could not be saved: %s', 'epicforms' ), $e->getMessage() ) );
		}

		return [
			'form'     => $form,
			'warnings' => array_values( array_unique( $this->warnings ) ),
		];
	}

	/**
	 * Every component of the current form by id: kind and stored array.
	 *
	 * @param array $current Stored form JSON.
	 *
	 * @return array<string, array{kind: string, item: array}>
	 */
	private function index( array $current ): array {
		$index = [];

		foreach ( self::list_of( $current['steps'] ?? [] ) as $step ) {
			foreach ( self::list_of( $step['fields'] ?? [] ) as $field ) {
				$index[ (string) ( $field['id'] ?? '' ) ] = [
					'kind' => 'field',
					'item' => $field,
				];
			}
		}

		foreach ( [
			'actions' => 'action',
			'pinned'  => 'pinned',
		] as $key => $kind ) {
			foreach ( self::list_of( $current[ $key ] ?? [] ) as $item ) {
				$index[ (string) ( $item['id'] ?? '' ) ] = [
					'kind' => $kind,
					'item' => $item,
				];
			}
		}

		unset( $index[''] );

		return $index;
	}

	/**
	 * The actions or pinned components: as sent, or the current ones.
	 *
	 * @param array  $input    Agent's form.
	 * @param array  $current  Stored form JSON.
	 * @param string $key      `actions` or `pinned`.
	 * @param string $kind     `action` or `pinned`.
	 * @param array  $existing Current components by id.
	 * @param array  $used     Ids already taken (shared).
	 *
	 * @return array|WP_Error
	 */
	private function components( array $input, array $current, string $key, string $kind, array $existing, array &$used ) {
		if ( ! array_key_exists( $key, $input ) ) {
			$items = self::list_of( $current[ $key ] ?? [] );

			foreach ( $items as $item ) {
				$used[ (string) ( $item['id'] ?? '' ) ] = true;
			}

			return $items;
		}

		$items = [];

		foreach ( self::list_of( $input[ $key ] ) as $n => $raw ) {
			$where = 'action' === $kind
				/* translators: %d: action number. */
				? sprintf( __( 'Action %d', 'epicforms' ), $n + 1 )
				/* translators: %d: number. */
				: sprintf( __( 'Pinned component %d', 'epicforms' ), $n + 1 );

			$item = $this->item( $raw, $kind, $where, $existing, $used );

			if ( is_wp_error( $item ) ) {
				return $item;
			}

			$items[] = $item;
		}

		return $items;
	}

	/**
	 * One component as it will be stored, or why it can't be.
	 *
	 * @param mixed  $raw      Component as sent.
	 * @param string $kind     `field`, `action` or `pinned`.
	 * @param string $where    Where it was, for messages.
	 * @param array  $existing Current components by id.
	 * @param array  $used     Ids already taken (shared).
	 *
	 * @return array|WP_Error
	 */
	private function item( $raw, string $kind, string $where, array $existing, array &$used ) {
		if ( ! is_array( $raw ) ) {
			/* translators: %s: "Step 1, field 2". */
			return self::error( sprintf( __( '%s isn’t a component.', 'epicforms' ), $where ) );
		}

		$id        = is_string( $raw['id'] ?? null ) ? $raw['id'] : '';
		$component = is_string( $raw['component'] ?? null ) ? $raw['component'] : '';

		// A built-in message sent without its id is the form's own one.
		if ( '' === $id && 'action' === $kind && in_array( $component, self::BUILT_INS, true ) ) {
			foreach ( $existing as $existing_id => $entry ) {
				if ( 'action' === $entry['kind'] && ( $entry['item']['component'] ?? '' ) === $component && ! isset( $used[ $existing_id ] ) ) {
					$id = (string) $existing_id;
					break;
				}
			}
		}

		if ( '' !== $id && isset( $existing[ $id ] ) && ! isset( $used[ $id ] ) ) {
			$entry  = $existing[ $id ];
			$stored = (string) ( $entry['item']['component'] ?? '' );

			if ( $entry['kind'] !== $kind ) {
				/* translators: 1: "Step 1, field 2", 2: component id. */
				return self::error( sprintf( __( '%1$s: %2$s belongs somewhere else on the form (fields, actions and pinned components each keep their own).', 'epicforms' ), $where, $id ) );
			}

			if ( '' !== $component && $component !== $stored ) {
				/* translators: 1: "Step 1, field 2", 2: stored component, 3: component sent. */
				return self::error( sprintf( __( '%1$s is a %2$s and can’t become a %3$s. Remove it and add a new one instead.', 'epicforms' ), $where, $stored, $component ) );
			}

			$used[ $id ] = true;

			return $this->with_props( $entry['item'], $stored, $raw, $where, false );
		}

		$entry = $this->catalog['components'][ $component ] ?? null;

		if ( null === $entry || $entry['kind'] !== $kind ) {
			return '' !== $id && isset( $used[ $id ] )
				/* translators: 1: "Step 1, field 2", 2: component id. */
				? self::error( sprintf( __( '%1$s: the id %2$s is used twice.', 'epicforms' ), $where, $id ) )
				/* translators: 1: "Step 1, field 2", 2: component name. */
				: self::error( sprintf( __( '%1$s: "%2$s" isn’t something this site’s forms have here.', 'epicforms' ), $where, $component ) );
		}

		if ( ! $entry['addable'] && ! in_array( $component, self::BUILT_INS, true ) ) {
			/* translators: 1: "Step 1, field 2", 2: component name. */
			return self::error( sprintf( __( '%1$s: %2$s can’t be added this way; add it in the form editor.', 'epicforms' ), $where, $component ) );
		}

		$item = $this->fresh( $component, $kind );

		return $this->with_props( $item, $component, $raw, $where, true );
	}

	/**
	 * A new component with the editor's defaults, as the AI Assistant makes
	 * one: the palette's sample hint (and a Text field's sample placeholder)
	 * cleared, an action switched on.
	 *
	 * @param string $component Component name.
	 * @param string $kind      `field`, `action` or `pinned`.
	 *
	 * @return array
	 */
	private function fresh( string $component, string $kind ): array {
		$properties = Epicformbuilder_Services_Form_Defaults::of( $component, $this->catalog )['properties'];
		$item       = [
			'id'        => wp_generate_uuid4(),
			'component' => $component,
		] + $properties;

		if ( 'field' === $kind ) {
			if ( is_string( $item['hint'] ?? null ) ) {
				$item['hint'] = '';
			}

			if ( 'Text' === $component && is_string( $item['placeholder'] ?? null ) ) {
				$item['placeholder'] = '';
			}
		}

		if ( 'action' === $kind && ! in_array( $component, self::BUILT_INS, true ) ) {
			$item['active'] = true;
		}

		$this->added[ $item['id'] ] = true;

		return $item;
	}

	/**
	 * Gives a component added by the form rules (only `component` set) an id
	 * and the editor's defaults.
	 *
	 * @param array  $item Component.
	 * @param string $kind Kind.
	 *
	 * @return array
	 */
	private function complete( array $item, string $kind ): array {
		if ( isset( $item['id'] ) && is_string( $item['id'] ) && '' !== $item['id'] ) {
			return $item;
		}

		$fresh = $this->fresh( (string) $item['component'], $kind );

		return array_merge( $fresh, $item, [ 'id' => $fresh['id'] ] );
	}

	/**
	 * Sets the catalog properties sent on a component.
	 *
	 * @param array  $item      Stored (or new) component.
	 * @param string $component Its component name.
	 * @param array  $raw       Component as sent.
	 * @param string $where     Where it was, for messages.
	 * @param bool   $is_new    Whether it is new.
	 *
	 * @return array
	 */
	private function with_props( array $item, string $component, array $raw, string $where, bool $is_new ): array {
		$props   = $this->catalog['components'][ $component ]['props'] ?? [];
		$ignored = array_diff( array_keys( $raw ), array_merge( [ 'id', 'component' ], array_keys( $props ) ) );

		if ( [] !== $ignored ) {
			/* translators: 1: "Step 1, field 2", 2: property names. */
			$this->warnings[] = sprintf( __( '%1$s: %2$s can’t be set this way and was left as it was.', 'epicforms' ), $where, implode( ', ', $ignored ) );
		}

		$values = $this->rules->checked_props( $component, $raw );

		foreach ( array_diff( array_intersect( array_keys( $raw ), array_keys( $props ) ), array_keys( $values ) ) as $bad ) {
			/* translators: 1: "Step 1, field 2", 2: property name. */
			$this->warnings[] = sprintf( __( '%1$s: the value of %2$s wasn’t usable and was left out.', 'epicforms' ), $where, $bad );
		}

		if ( isset( $values['body'] ) && is_string( $values['body'] ) ) {
			$values['body'] = self::mention( $values['body'] );
		}

		// Pre-selected choices must still be among the choices.
		if ( isset( $values['options'] ) && is_array( $item['defaults'] ?? null ) ) {
			$item['defaults'] = array_values( array_intersect( $item['defaults'], $values['options'] ) );
		}

		if ( 'Autoresponder' === $component && array_key_exists( 'to', $values ) ) {
			$item['wantedTo'] = $values['to'];
			unset( $values['to'] );
		} elseif ( 'Autoresponder' === $component && $is_new ) {
			$item['wantedTo'] = 'email';
		}

		return array_merge( $item, $values );
	}

	/**
	 * Adds any built-in message the actions lack (the current one, else a
	 * new one) and puts them first, as on a new form.
	 *
	 * @param array $actions Actions.
	 * @param array $current Stored form JSON.
	 *
	 * @return array
	 */
	private function with_built_ins( array $actions, array $current ): array {
		$built_ins = [];

		foreach ( self::BUILT_INS as $component ) {
			$found = null;

			foreach ( $actions as $a => $action ) {
				if ( $component === $action['component'] ) {
					$found = $action;
					unset( $actions[ $a ] );
					break;
				}
			}

			if ( null === $found ) {
				foreach ( self::list_of( $current['actions'] ?? [] ) as $action ) {
					if ( ( $action['component'] ?? '' ) === $component ) {
						$found = $action;
						break;
					}
				}
			}

			$built_ins[] = $found ?? $this->fresh( $component, 'action' );
		}

		return array_merge( $built_ins, array_values( $actions ) );
	}

	/**
	 * Gives every new Email field a data tag, so a confirmation email can
	 * reply to it (as the AI Assistant does).
	 *
	 * @param array $fields Every field of the form.
	 *
	 * @return array
	 */
	private function email_tags( array $fields ): array {
		foreach ( $fields as $f => $field ) {
			if ( 'Email' === $field['component'] && isset( $this->added[ $field['id'] ] ) && '' === (string) ( $field['tag'] ?? '' ) ) {
				$fields[ $f ]['tag'] = self::unique_tag( 'email', $fields );
			}
		}

		return $fields;
	}

	/**
	 * Puts updated fields back on their steps.
	 *
	 * @param array $steps  Steps.
	 * @param array $fields Every field, updated.
	 *
	 * @return array
	 */
	private function with_fields( array $steps, array $fields ): array {
		$by_id = array_column( $fields, null, 'id' );

		foreach ( $steps as $s => $step ) {
			foreach ( $step['fields'] as $f => $field ) {
				$steps[ $s ]['fields'][ $f ] = $by_id[ $field['id'] ];
			}
		}

		return $steps;
	}

	/**
	 * The editor's rules for actions: a confirmation email goes to an Email
	 * field's tag, a new redirect needs an address, a new notification
	 * should have a recipient.
	 *
	 * @param array $actions Actions.
	 * @param array $fields  Every field of the form.
	 *
	 * @return array|WP_Error
	 */
	private function action_rules( array $actions, array $fields ) {
		foreach ( $actions as $a => $action ) {
			$component = $action['component'];
			$is_new    = isset( $this->added[ $action['id'] ] );

			if ( 'Autoresponder' === $component && array_key_exists( 'wantedTo', $action ) ) {
				$actions[ $a ]['to'] = $this->reply_tag( (string) $action['wantedTo'], $fields );
			}

			unset( $actions[ $a ]['wantedTo'] );

			if ( 'Redirect' === $component && $is_new && '' === (string) ( $action['url'] ?? '' ) ) {
				return self::error( __( 'A new Redirect needs the full http(s) address of the page to send visitors to (url).', 'epicforms' ) );
			}

			if ( 'Notification' === $component && $is_new && '' === trim( (string) ( $action['to'] ?? '' ) ) ) {
				$this->warnings[] = __( 'The notification email has no recipient yet; set one (to) before publishing.', 'epicforms' );
			}
		}

		return $actions;
	}

	/**
	 * The tag a confirmation email replies to: the wanted one if an Email
	 * field has it, else the first Email field's.
	 *
	 * @param string $wanted Tag asked for (with or without #).
	 * @param array  $fields Every field of the form.
	 *
	 * @return string
	 */
	private function reply_tag( string $wanted, array $fields ): string {
		$wanted = (string) preg_replace( '/[^\w-]/', '', ltrim( trim( $wanted ), '#' ) );
		$tags   = [];

		foreach ( $fields as $field ) {
			if ( 'Email' === $field['component'] && '' !== (string) ( $field['tag'] ?? '' ) ) {
				$tags[] = (string) $field['tag'];
			}
		}

		if ( '' !== $wanted && in_array( $wanted, $tags, true ) ) {
			return $wanted;
		}

		if ( [] !== $tags ) {
			return $tags[0];
		}

		$this->warnings[] = __( 'The confirmation email has no Email field to send to yet; add one with a data tag before publishing.', 'epicforms' );

		return $wanted;
	}

	/**
	 * A step's fields in the order they show and its grid layout.
	 *
	 * Rows as sent win; else the current rows, with new fields put on a row
	 * of their own where the field list places them; else (or when the field
	 * list reorders the current fields) one row per field in list order. A
	 * `last` component (Submit, payment fields) ends up at the bottom.
	 *
	 * @param array      $fields         The step's fields.
	 * @param array|null $rows_in        Rows as sent.
	 * @param array      $current_layout The step's current layout.
	 *
	 * @return array{0: array, 1: array} Fields, layout items.
	 */
	private function layout( array $fields, ?array $rows_in, array $current_layout ): array {
		$ids     = array_column( $fields, 'id' );
		$by_id   = array_column( $fields, null, 'id' );
		$current = array_column( array_filter( $current_layout, 'is_array' ), null, 'i' );

		if ( null !== $rows_in ) {
			$rows = $this->rows_sent( $rows_in, $fields );
		} else {
			$kept    = array_values( array_filter( $ids, static fn( $id ) => isset( $current[ $id ] ) ) );
			$rows    = self::rows_of( $current_layout, $kept );
			$shown   = array_merge( ...array_merge( [ [] ], array_column( $rows, 'fields' ) ) );
			$ordered = array_values( array_filter( $kept, static fn( $id ) => in_array( $id, $shown, true ) ) );

			if ( $ordered !== $shown ) {
				// The list moves fields around: follow it, one field per row.
				$this->warnings[] = __( 'Fields were put one per row in the order given; send a step’s rows to place fields side by side.', 'epicforms' );
				$rows             = [];
			}

			$rows = self::insert_new( $rows, $ids );
		}

		// `last` components at the bottom, Submit last of all.
		$last   = [];
		$submit = [];

		foreach ( $rows as $r => $row ) {
			foreach ( $row['fields'] as $c => $id ) {
				$component = $by_id[ $id ]['component'];

				if ( empty( $this->catalog['components'][ $component ]['last'] ) ) {
					continue;
				}

				if ( 'Submit' === $component ) {
					$submit[] = $id;
				} else {
					$last[] = $id;
				}

				unset( $rows[ $r ]['fields'][ $c ], $rows[ $r ]['widths'][ $c ] );
			}
		}

		foreach ( array_merge( $last, $submit ) as $id ) {
			$rows[] = [
				'fields' => [ $id ],
				'widths' => [ self::GRID_COLUMNS ],
			];
		}

		// Layout items, row by row.
		$ordered = [];
		$layout  = [];
		$y       = 0;

		foreach ( $rows as $row ) {
			$row_ids = array_values( $row['fields'] );

			if ( [] === $row_ids ) {
				continue;
			}

			$widths = array_values( $row['widths'] );
			$sizes  = [];

			foreach ( $row_ids as $id ) {
				$size         = Epicformbuilder_Services_Form_Defaults::of( $by_id[ $id ]['component'], $this->catalog );
				$sizes[ $id ] = [
					'h'    => (int) ( $current[ $id ]['h'] ?? $size['h'] ),
					'minH' => (int) ( $current[ $id ]['minH'] ?? $size['minH'] ),
				];
			}

			$height = max( array_column( $sizes, 'h' ) );
			$x      = 0;

			foreach ( $row_ids as $c => $id ) {
				$w = max( 1, min( self::GRID_COLUMNS - $x, (int) ( $widths[ $c ] ?? self::GRID_COLUMNS ) ) );

				$layout[]  = [
					'i'    => $id,
					'x'    => min( $x, self::GRID_COLUMNS - 1 ),
					'y'    => $y,
					'w'    => $w,
					'h'    => $height,
					'minH' => min( $sizes[ $id ]['minH'], $height ),
				];
				$ordered[] = $by_id[ $id ];
				$x        += $w;
			}

			$y += $height;
		}

		return [ $ordered, $layout ];
	}

	/**
	 * Rows as sent, checked: known field ids once each, at most 12 per row,
	 * widths adding up to 12 (else equal widths). Fields the rows leave out
	 * (new ones, whose ids nobody knew yet) get a row each where the field
	 * list puts them.
	 *
	 * @param array $rows_in Rows as sent.
	 * @param array $fields  The step's fields, in list order.
	 *
	 * @return array
	 */
	private function rows_sent( array $rows_in, array $fields ): array {
		$ids    = array_column( $fields, 'id' );
		$rows   = [];
		$placed = [];

		foreach ( self::list_of( $rows_in ) as $row ) {
			$row_ids = [];

			foreach ( self::list_of( is_array( $row ) ? ( $row['fields'] ?? [] ) : [] ) as $id ) {
				if ( is_string( $id ) && in_array( $id, $ids, true ) && ! isset( $placed[ $id ] ) && count( $row_ids ) < self::GRID_COLUMNS ) {
					$row_ids[]     = $id;
					$placed[ $id ] = true;
				}
			}

			if ( [] === $row_ids ) {
				continue;
			}

			$widths = is_array( $row['widths'] ?? null ) ? array_values( $row['widths'] ) : [];
			$valid  = count( $widths ) === count( $row_ids )
				&& [] === array_filter( $widths, static fn( $w ) => ! is_int( $w ) || $w < 1 )
				&& self::GRID_COLUMNS === array_sum( $widths );

			if ( ! $valid && [] !== $widths ) {
				$this->warnings[] = __( 'A row’s widths didn’t add up to 12 for its fields, so its fields got equal widths.', 'epicforms' );
			}

			$rows[] = [
				'fields' => $row_ids,
				'widths' => $valid ? $widths : self::even_widths( count( $row_ids ) ),
			];
		}

		foreach ( $fields as $field ) {
			$forgotten = ! isset( $placed[ $field['id'] ] )
				&& ! isset( $this->added[ $field['id'] ] )
				&& empty( $this->catalog['components'][ $field['component'] ]['last'] );

			if ( $forgotten ) {
				$this->warnings[] = __( 'Some fields weren’t in the rows, so they were put on rows of their own.', 'epicforms' );
				break;
			}
		}

		return self::insert_new( $rows, $ids );
	}

	/**
	 * Puts every field the rows lack on a row of its own: before the row of
	 * the next field in list order that has one, else at the end.
	 *
	 * @param array    $rows Rows.
	 * @param string[] $ids  The step's field ids, in list order.
	 *
	 * @return array
	 */
	private static function insert_new( array $rows, array $ids ): array {
		foreach ( $ids as $n => $id ) {
			$row_of = static function ( string $wanted ) use ( &$rows ): ?int {
				foreach ( $rows as $r => $row ) {
					if ( in_array( $wanted, $row['fields'], true ) ) {
						return $r;
					}
				}

				return null;
			};

			if ( null !== $row_of( $id ) ) {
				continue;
			}

			$at = count( $rows );

			foreach ( array_slice( $ids, $n + 1 ) as $next ) {
				$r = $row_of( $next );

				if ( null !== $r ) {
					$at = $r;
					break;
				}
			}

			array_splice(
				$rows,
				$at,
				0,
				[
					[
						'fields' => [ $id ],
						'widths' => [ self::GRID_COLUMNS ],
					],
				]
			);
		}

		return $rows;
	}

	/**
	 * Equal column widths adding up to 12.
	 *
	 * @param int $count Columns.
	 *
	 * @return int[]
	 */
	private static function even_widths( int $count ): array {
		$widths = [];

		for ( $i = 0; $i < $count; $i++ ) {
			$widths[] = intdiv( self::GRID_COLUMNS, $count ) + ( $i < self::GRID_COLUMNS % $count ? 1 : 0 );
		}

		return $widths;
	}

	// ---------------------------------------------------------------------
	// Publishing
	// ---------------------------------------------------------------------

	/**
	 * Why a form shouldn't be published as it is, the server's twin of the
	 * editor's Publish checks for core components: a redirect without a
	 * usable address, a confirmation email without an Email field to go to,
	 * more than one spam check or one without its keys, an alert whose
	 * settings would be refused, a File field that can't take files.
	 *
	 * @param array $json Stored form JSON.
	 *
	 * @return string[] Plain sentences; empty when it can be published.
	 */
	public static function publish_problems( array $json ): array {
		$problems = [];

		try {
			$now  = gmdate( 'Y-m-d H:i:s' );
			$form = ( new Epicformbuilder_Factories_Form() )->form( (string) ( $json['id'] ?? '' ), 1, (string) wp_json_encode( $json, JSON_UNESCAPED_SLASHES ), 0, $now, $now );
		} catch ( Throwable $e ) {
			/* translators: %s: the problem. */
			return [ sprintf( __( 'The form could not be read: %s', 'epicforms' ), $e->getMessage() ) ];
		}

		$email_tags = [];

		foreach ( $form->json->steps as $step ) {
			foreach ( $step->fields as $field ) {
				if ( Epicformbuilder_Models_Form_Json_Field::TYPE_EMAIL === $field->component && '' !== $field->tag ) {
					$email_tags[] = $field->tag;
				}

				if ( $field instanceof Epicformbuilder_Models_Form_Json_Field_File_Upload ) {
					$name = '' !== $field->label ? $field->label : __( 'File Upload', 'epicforms' );
					$max  = $field->multiple ? max( 1, $field->max_number_of_files ) : 1;

					if ( $field->min_number_of_files > $max ) {
						/* translators: %s: field label. */
						$problems[] = sprintf( __( '%s: the minimum number of files is higher than the maximum.', 'epicforms' ), $name );
					}

					if ( null === Epicformbuilder_Services_File_Storage::get( '' !== $field->storage ? $field->storage : 'local' ) ) {
						/* translators: %s: field label. */
						$problems[] = sprintf( __( '%s: its file storage isn’t available. Choose another storage in the field’s settings.', 'epicforms' ), $name );
					}
				}
			}
		}

		array_push( $problems, ...self::availability_problems( $json, $form ) );

		$captchas = 0;

		foreach ( $form->json->actions as $action ) {
			if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Captcha ) {
				++$captchas;

				if ( $action->active && ( '' === trim( $action->site_key ) || '' === trim( $action->site_secret ) ) ) {
					/* translators: %s: component name. */
					$problems[] = sprintf( __( '%s needs a site key and a secret key, which the site owner adds in the form editor.', 'epicforms' ), $action->component );
				}

				if ( $action->active && $action instanceof Epicformbuilder_Models_Form_Json_Action_Captcha_Recaptcha && ( $action->threshold < 0 || $action->threshold > 1 ) ) {
					$problems[] = __( 'reCAPTCHA v3: choose a threshold between 0.0 and 1.0.', 'epicforms' );
				}
			}

			if ( ! $action->active ) {
				continue;
			}

			if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Redirect_After_Submit && '' === Epicformbuilder_Models_Form_Json_Action_Redirect_After_Submit::safe_url( $action->url ) ) {
				$problems[] = __( 'Redirect URL must be a valid http(s) address.', 'epicforms' );
			}

			if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Confirmation_Email ) {
				if ( ! in_array( $action->to, $email_tags, true ) ) {
					$problems[] = __( 'Confirmation email: choose the Email field to send it to.', 'epicforms' );
				}

				if ( '' !== $action->reply_to && ! is_email( $action->reply_to ) ) {
					$problems[] = __( 'Confirmation email: the Reply-To address is not a valid email.', 'epicforms' );
				}
			}

			if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert ) {
				$problem = Epicformbuilder_Services_Alerts::problem( $action );

				if ( null !== $problem ) {
					$problems[] = $problem;
				}
			}
		}

		if ( $captchas > 1 ) {
			$problems[] = __( 'Use one spam protection check per form: keep one of Turnstile, hCaptcha and reCAPTCHA v3, and delete the others.', 'epicforms' );
		}

		/**
		 * Filters why a form shouldn't be published outside the editor (the
		 * Abilities API's publish-form). The editor runs each component's own
		 * Publish check in the browser; an add-on adds the server's twin of
		 * its check here, so agents can't publish a form its component
		 * would break.
		 *
		 * @since 1.2.0
		 *
		 * @param string[] $problems Plain sentences.
		 * @param array    $json     Stored form JSON.
		 */
		$problems = apply_filters( 'epicforms_form_publish_problems', $problems, $json );

		return array_values( array_unique( array_filter( (array) $problems, 'is_string' ) ) );
	}

	/**
	 * Why the form's schedule and entry limits shouldn't be published as they
	 * are; the editor's validateAvailability() says the same in the same words.
	 * Counts are read as stored (the form models would round a bad one up to 1),
	 * and only enabled limits are checked.
	 *
	 * @param array                       $json Stored form JSON.
	 * @param Epicformbuilder_Models_Form $form The form read from it.
	 *
	 * @return string[]
	 */
	private static function availability_problems( array $json, Epicformbuilder_Models_Form $form ): array {
		$problems = [];
		$raw      = is_array( $json['availability'] ?? null ) ? $json['availability'] : [];
		$settings = Epicformbuilder_Models_Form_Json_Availability::sanitize( $raw );

		// 'Y-m-d H:i' strings sort in time order.
		if ( '' !== $settings['opensAt'] && '' !== $settings['closesAt'] && $settings['closesAt'] <= $settings['opensAt'] ) {
			$problems[] = __( "The form's close date must be after its open date.", 'epicforms' );
		}

		$whole_number = static function ( $limit ): bool {
			if ( ! is_array( $limit ) || ! array_key_exists( 'count', $limit ) ) {
				return true; // Never set: the default applies.
			}

			$count = $limit['count'];

			return ( is_int( $count ) || is_float( $count ) || ( is_string( $count ) && is_numeric( $count ) ) )
				&& floor( (float) $count ) === (float) $count
				&& (float) $count >= 1;
		};

		if ( ( $settings['total']['enabled'] && ! $whole_number( $raw['total'] ?? null ) ) || ( $settings['person']['enabled'] && ! $whole_number( $raw['person'] ?? null ) ) ) {
			$problems[] = __( 'Entry limits must be whole numbers of 1 or more.', 'epicforms' );
		}

		$email_field = $settings['person']['emailField'];

		if ( $settings['person']['enabled'] && '' !== $email_field ) {
			$found = null;

			foreach ( $form->json->steps as $step ) {
				foreach ( $step->fields as $field ) {
					if ( $field->id === $email_field && Epicformbuilder_Models_Form_Json_Field::TYPE_EMAIL === $field->component ) {
						$found = $field;
					}
				}
			}

			if ( null === $found ) {
				$problems[] = __( 'The per-person limit uses an email field that is no longer on the form.', 'epicforms' );
			} elseif ( ! $found->required ) {
				$problems[] = __( "The per-person limit's email field must be Required.", 'epicforms' );
			}
		}

		return $problems;
	}

	// ---------------------------------------------------------------------
	// Helpers
	// ---------------------------------------------------------------------

	/**
	 * Quill mention spans for `{{#tag}}`: what the editor writes and the tag
	 * service reads.
	 *
	 * @param string $html Email body.
	 *
	 * @return string
	 */
	public static function mention( string $html ): string {
		return (string) preg_replace_callback(
			'/\{\{#([\w-]+)\}\}/',
			static fn( $m ) => sprintf(
				'<span class="mention" data-id="%1$s" data-value="%1$s" data-denotation-char="#">&#xFEFF;<span contenteditable="false">&#xFEFF;<span class="ql-mention-denotation-char">#</span>%1$s</span>&#xFEFF;</span>',
				$m[1]
			),
			$html
		);
	}

	/**
	 * `{{#tag}}` for each Quill mention span.
	 *
	 * @param string $html Stored email body.
	 *
	 * @return string
	 */
	public static function unmention( string $html ): string {
		return (string) preg_replace(
			'#<span class="mention"[^>]*\bdata-id="([\w-]+)"[^>]*>(?:(?!</span>).)*<span[^>]*>(?:(?!</span>).)*<span[^>]*>\#</span>(?:(?!</span>).)*</span>(?:(?!</span>).)*</span>#su',
			'{{#$1}}',
			$html
		);
	}

	/**
	 * A tag not used by another field yet.
	 *
	 * @param string $base   Wanted tag.
	 * @param array  $fields Every field.
	 *
	 * @return string
	 */
	private static function unique_tag( string $base, array $fields ): string {
		$used = array_filter( array_map( static fn( $f ) => (string) ( $f['tag'] ?? '' ), $fields ) );

		if ( ! in_array( $base, $used, true ) ) {
			return $base;
		}

		$n = 2;

		while ( in_array( "{$base}_{$n}", $used, true ) ) {
			++$n;
		}

		return "{$base}_{$n}";
	}

	/**
	 * The list values of an array (anything else: empty).
	 *
	 * @param mixed $value Value.
	 *
	 * @return array
	 */
	private static function list_of( $value ): array {
		return is_array( $value ) ? array_values( $value ) : [];
	}

	/**
	 * Plain text, trimmed and cut to a length.
	 *
	 * @param mixed $value Value.
	 * @param int   $max   Most characters.
	 *
	 * @return string
	 */
	private static function text( $value, int $max ): string {
		return is_scalar( $value ) && ! is_bool( $value ) ? trim( mb_substr( wp_strip_all_tags( (string) $value ), 0, $max ) ) : '';
	}

	/**
	 * An input error.
	 *
	 * @param string $message What is wrong.
	 *
	 * @return WP_Error
	 */
	private static function error( string $message ): WP_Error {
		return new WP_Error( 'epicforms_invalid_form', $message, [ 'status' => 400 ] );
	}
}
