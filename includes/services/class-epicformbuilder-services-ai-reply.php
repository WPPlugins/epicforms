<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-services-ai-catalog.php';

/**
 * Checks an AI Assistant reply before the editor sees it.
 *
 * Whatever a provider returns is untrusted model output. This keeps only
 * what the catalog allows (components, their properties with values of the
 * declared type, known operations with typed parameters) and applies the
 * form rules the editor applies to a new form:
 *  - one Submit button, at the end of the last step, and every component
 *    marked `last` (payment fields) on the last step too;
 *  - a component's per-form limit (`max`) and one component per `group`
 *    (one spam check, one payment field);
 *  - several steps only with a multi-step component (`steps`), and that
 *    component only with at least that many steps.
 *
 * The editor then builds the full form (ids, defaults, layout) and applies
 * the operations to the form being edited.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_AI_Reply {

	/**
	 * Longest text property kept, in characters.
	 */
	const MAX_TEXT = 20000;

	/**
	 * Longest message kept, in characters.
	 */
	const MAX_MESSAGE = 4000;

	/**
	 * Most fields kept on a new form.
	 */
	const MAX_FIELDS = 100;

	/**
	 * Most operations kept from one reply.
	 */
	const MAX_OPERATIONS = 50;

	/**
	 * Operation names models use instead of the real ones.
	 */
	const OPERATION_ALIASES = [
		'insert_field'  => 'add_field',
		'create_field'  => 'add_field',
		'new_field'     => 'add_field',
		'modify_field'  => 'update_field',
		'change_field'  => 'update_field',
		'edit_field'    => 'update_field',
		'delete_field'  => 'remove_field',
		'rename_form'   => 'update_form_title',
		'create_action' => 'add_action',
		'modify_action' => 'update_action',
		'edit_action'   => 'update_action',
		'delete_action' => 'remove_action',
	];

	/**
	 * Catalog.
	 *
	 * @var array
	 */
	private array $catalog;

	/**
	 * What the user should hear about.
	 *
	 * @var string[]
	 */
	private array $warnings = [];

	/**
	 * Builds a checker for one reply.
	 *
	 * @param array $catalog Catalog (Epicformbuilder_Services_AI_Catalog::get()).
	 */
	public function __construct( array $catalog ) {
		$this->catalog = $catalog;
	}

	/**
	 * Reads the reply object out of a model's text: the JSON itself, JSON in
	 * a Markdown code block or among other text, JSON with trailing commas.
	 * Text with no JSON in it at all is taken as a plain answer.
	 *
	 * @param string $text Model output.
	 *
	 * @return array|WP_Error
	 */
	public static function parse( string $text ) {
		$text = trim( $text );

		if ( '' === $text ) {
			return self::unusable();
		}

		$candidates = [ $text ];

		if ( 1 === preg_match( '/```(?:json)?\s*(.*?)```/s', $text, $match ) ) {
			$candidates[] = trim( $match[1] );
		}

		$start = strpos( $text, '{' );
		$end   = strrpos( $text, '}' );

		if ( false !== $start && false !== $end && $end > $start ) {
			$candidates[] = substr( $text, $start, $end - $start + 1 );
		}

		foreach ( $candidates as $candidate ) {
			foreach ( [ $candidate, (string) preg_replace( '/,\s*([}\]])/', '$1', $candidate ) ] as $json ) {
				$decoded = json_decode( $json, true );

				if ( is_array( $decoded ) ) {
					return $decoded;
				}
			}
		}

		if ( false === $start ) {
			return [
				'type'    => 'text',
				'message' => $text,
			];
		}

		return self::unusable();
	}

	/**
	 * The error for a reply that can't be read.
	 *
	 * @return WP_Error
	 */
	public static function unusable(): WP_Error {
		return new WP_Error(
			'epicforms_ai_unusable_reply',
			__( 'The AI model’s answer couldn’t be read. Try again, or try a model that supports JSON output.', 'epicforms' ),
			[ 'status' => 502 ]
		);
	}

	/**
	 * The checked reply: `type` (text|form|update), `message`, `form` (a new
	 * form, for `form`), `operations` (for `update`, or changes to the new
	 * form) and `warnings` (plain sentences for the user).
	 *
	 * @param mixed      $raw     Decoded reply.
	 * @param array|null $current The form being edited.
	 *
	 * @return array|WP_Error
	 */
	public function normalise( $raw, ?array $current ) {
		if ( ! is_array( $raw ) ) {
			return self::unusable();
		}

		$message = is_string( $raw['message'] ?? null ) ? trim( mb_substr( $raw['message'], 0, self::MAX_MESSAGE ) ) : '';
		$type    = is_string( $raw['type'] ?? null ) ? $raw['type'] : '';
		$has_ops = is_array( $raw['operations'] ?? null ) && [] !== $raw['operations'];

		if ( ! in_array( $type, [ 'text', 'form', 'update' ], true ) ) {
			$type = is_array( $raw['form'] ?? null ) ? 'form' : ( $has_ops ? 'update' : 'text' );
		}

		$reply = [
			'type'       => $type,
			'message'    => $message,
			'form'       => null,
			'operations' => [],
			'warnings'   => [],
		];

		if ( 'form' === $type ) {
			$form = is_array( $raw['form'] ?? null ) ? $this->form( $raw['form'] ) : null;

			if ( null === $form ) {
				return $this->as_text( $reply, __( 'The assistant’s form had no fields this site can use, so nothing was changed. Try describing the fields you need.', 'epicforms' ) );
			}

			$reply['form']       = $form;
			$reply['operations'] = $has_ops ? $this->operations( $raw['operations'], $form ) : [];
		} elseif ( 'update' === $type ) {
			$reply['operations'] = $has_ops ? $this->operations( $raw['operations'], $current ?? [] ) : [];

			if ( [] === $reply['operations'] ) {
				return $this->as_text( $reply, __( 'None of the assistant’s changes could be applied, so the form is unchanged.', 'epicforms' ) );
			}
		}

		if ( '' === $reply['message'] && 'text' === $type ) {
			return self::unusable();
		}

		$reply['warnings'] = array_values( array_unique( $this->warnings ) );

		return $reply;
	}

	/**
	 * Turns a reply whose changes all fell away into a text reply that says so.
	 *
	 * @param array  $reply   Reply so far.
	 * @param string $problem What went wrong.
	 *
	 * @return array
	 */
	private function as_text( array $reply, string $problem ): array {
		$this->warnings[] = $problem;

		return [
			'type'       => 'text',
			'message'    => $reply['message'],
			'form'       => null,
			'operations' => [],
			'warnings'   => array_values( array_unique( $this->warnings ) ),
		];
	}

	// ---------------------------------------------------------------------
	// New forms
	// ---------------------------------------------------------------------

	/**
	 * A new form, or null when no field is left.
	 *
	 * @param array $raw The reply's `form`.
	 *
	 * @return array|null
	 */
	private function form( array $raw ): ?array {
		$raw_steps = is_array( $raw['steps'] ?? null ) && [] !== $raw['steps']
			? $raw['steps']
			: ( is_array( $raw['fields'] ?? null ) ? [ [ 'fields' => $raw['fields'] ] ] : [] );

		$steps = [];
		$total = 0;

		foreach ( array_values( $raw_steps ) as $s => $raw_step ) {
			if ( ! is_array( $raw_step ) ) {
				continue;
			}

			$fields = [];

			foreach ( is_array( $raw_step['fields'] ?? null ) ? array_values( $raw_step['fields'] ) : [] as $f => $raw_field ) {
				if ( $total >= self::MAX_FIELDS ) {
					break;
				}

				$field = $this->component( $raw_field, 'field', sprintf( 'Step %d, field %d', $s + 1, $f + 1 ), true );

				if ( null !== $field ) {
					$fields[] = $field;
					++$total;
				}
			}

			if ( [] === $fields ) {
				continue;
			}

			$steps[] = [
				'title'       => self::string( $raw_step['title'] ?? '', 200 ),
				'description' => self::string( $raw_step['description'] ?? '', 1000 ),
				'fields'      => $fields,
			];
		}

		if ( [] === $steps ) {
			return null;
		}

		$actions = [];

		foreach ( is_array( $raw['actions'] ?? null ) ? array_values( $raw['actions'] ) : [] as $a => $raw_action ) {
			$action = $this->component( $raw_action, 'action', sprintf( 'Action %d', $a + 1 ), true, true );

			if ( null !== $action ) {
				$actions[] = $action;
			}
		}

		$pinned = [];

		foreach ( is_array( $raw['pinned'] ?? null ) ? array_values( $raw['pinned'] ) : [] as $p => $raw_pinned ) {
			$item = $this->component( $raw_pinned, 'pinned', sprintf( 'Pinned component %d', $p + 1 ), true );

			if ( null !== $item ) {
				$pinned[] = $item;
			}
		}

		[ $steps, $actions, $pinned ] = $this->form_rules( $steps, $actions, $pinned );

		if ( [] === $steps ) {
			return null;
		}

		$answers = 0;

		foreach ( $steps as $step ) {
			foreach ( $step['fields'] as $field ) {
				$answers += 'Submit' === $field['component'] ? 0 : 1;
			}
		}

		if ( 0 === $answers ) {
			return null;
		}

		$form = [
			'title'       => self::string( $raw['title'] ?? '', 200 ),
			'description' => self::string( $raw['description'] ?? '', 1000 ),
			'steps'       => $steps,
			'actions'     => $actions,
			'pinned'      => $pinned,
		];

		if ( '' === $form['title'] ) {
			$form['title'] = __( 'Untitled Form', 'epicforms' );
		}

		if ( is_array( $raw['tracking'] ?? null ) ) {
			$form['tracking'] = Epicformbuilder_Models_Form_Json_Tracking::sanitize( $raw['tracking'] );
		}

		return $form;
	}

	/**
	 * The form rules a new form gets (see the class description), applied to
	 * components in order: per-form limits, the multi-step rule, one Submit
	 * button and `last` components at the end of the last step. Components
	 * are arrays with a `component` key; any other keys (ids, properties) are
	 * kept. A Submit button or multi-step component the rules add has only
	 * its `component` key. What was changed is in warnings().
	 *
	 * @since 1.2.0
	 *
	 * @param array $steps   Steps, each with a `fields` list.
	 * @param array $actions Actions.
	 * @param array $pinned  Pinned components.
	 *
	 * @return array{0: array, 1: array, 2: array} Steps (empty when no field is left), actions, pinned.
	 */
	public function form_rules( array $steps, array $actions, array $pinned ): array {
		$steps   = $this->field_limits( $steps );
		$actions = $this->limits( $actions );
		$pinned  = $this->limits( $pinned );

		if ( [] === $steps ) {
			return [ [], $actions, $pinned ];
		}

		[ $steps, $pinned ] = $this->steps_rule( $steps, $pinned );
		$steps              = $this->submit_rule( $steps );
		$steps              = $this->last_rule( $steps );

		return [ $steps, $actions, $pinned ];
	}

	/**
	 * The catalog properties of `$values` for a component, each checked and
	 * of its declared type (anything else is left out).
	 *
	 * @since 1.2.0
	 *
	 * @param string $component Catalog component name.
	 * @param array  $values    Values as sent.
	 *
	 * @return array
	 */
	public function checked_props( string $component, array $values ): array {
		$entry = $this->catalog['components'][ $component ] ?? null;

		return null === $entry ? [] : $this->props( $values, $entry['props'] );
	}

	/**
	 * What the user should hear about so far: plain sentences.
	 *
	 * @since 1.2.0
	 *
	 * @return string[]
	 */
	public function warnings(): array {
		return array_values( array_unique( $this->warnings ) );
	}

	/**
	 * Several steps need a multi-step component, and it needs enough steps.
	 *
	 * @param array $steps  Steps.
	 * @param array $pinned Pinned components.
	 *
	 * @return array{0: array, 1: array}
	 */
	private function steps_rule( array $steps, array $pinned ): array {
		$multi = array_filter( Epicformbuilder_Services_AI_Catalog::of_kind( $this->catalog, 'pinned' ), static fn( $c ) => $c['steps'] > 0 );
		$found = null;

		foreach ( $pinned as $i => $item ) {
			if ( isset( $multi[ $item['component'] ] ) ) {
				$found = $i;
				break;
			}
		}

		if ( count( $steps ) > 1 && null === $found ) {
			if ( [] !== $multi ) {
				$pinned[] = [ 'component' => (string) array_key_first( $multi ) ];
				$found    = count( $pinned ) - 1;
			} else {
				$merged = $steps[0];

				foreach ( array_slice( $steps, 1 ) as $step ) {
					$merged['fields'] = array_merge( $merged['fields'], $step['fields'] );
				}

				$steps            = [ $merged ];
				$this->warnings[] = __( 'Multi-step forms aren’t available on this site, so all fields were put on one step.', 'epicforms' );
			}
		}

		if ( null !== $found ) {
			$component = $pinned[ $found ]['component'];
			$min       = $multi[ $component ]['steps'];

			if ( count( $steps ) < $min ) {
				array_splice( $pinned, $found, 1 );
				/* translators: 1: number of steps, 2: component name. */
				$this->warnings[] = sprintf( __( 'A multi-step form needs at least %1$d steps, so %2$s was left out.', 'epicforms' ), $min, $component );
			}
		}

		return [ $steps, array_values( $pinned ) ];
	}

	/**
	 * Exactly one Submit button (when the catalog has one).
	 *
	 * @param array $steps Steps.
	 *
	 * @return array
	 */
	private function submit_rule( array $steps ): array {
		if ( ! isset( $this->catalog['components']['Submit'] ) ) {
			return $steps;
		}

		$seen = false;

		foreach ( $steps as $s => $step ) {
			foreach ( $step['fields'] as $f => $field ) {
				if ( 'Submit' !== $field['component'] ) {
					continue;
				}

				if ( $seen ) {
					unset( $steps[ $s ]['fields'][ $f ] );
					$this->warnings[] = __( 'A form has one Submit button, so the extra one was left out.', 'epicforms' );
				}

				$seen = true;
			}

			$steps[ $s ]['fields'] = array_values( $steps[ $s ]['fields'] );
		}

		if ( ! $seen ) {
			$steps[ count( $steps ) - 1 ]['fields'][] = [ 'component' => 'Submit' ];
		}

		return $steps;
	}

	/**
	 * Moves every `last` component to the end of the last step, Submit last.
	 *
	 * @param array $steps Steps.
	 *
	 * @return array
	 */
	private function last_rule( array $steps ): array {
		$moving = [];

		foreach ( $steps as $s => $step ) {
			$keep = [];

			foreach ( $step['fields'] as $field ) {
				if ( ! empty( $this->catalog['components'][ $field['component'] ]['last'] ) ) {
					$moving[] = $field;
				} else {
					$keep[] = $field;
				}
			}

			$steps[ $s ]['fields'] = $keep;
		}

		// The Submit button closes the form, after any other `last` component.
		$submit = array_values( array_filter( $moving, static fn( $f ) => 'Submit' === $f['component'] ) );
		$others = array_values( array_filter( $moving, static fn( $f ) => 'Submit' !== $f['component'] ) );

		$last                     = count( $steps ) - 1;
		$steps[ $last ]['fields'] = array_merge( $steps[ $last ]['fields'], $others, $submit );

		return $steps;
	}

	/**
	 * Applies the per-form limits to the fields of every step, in order.
	 *
	 * @param array $steps Steps.
	 *
	 * @return array
	 */
	private function field_limits( array $steps ): array {
		$seen = [];

		foreach ( $steps as $s => $step ) {
			$steps[ $s ]['fields'] = $this->limits( $step['fields'], $seen );
		}

		return array_values( array_filter( $steps, static fn( $step ) => [] !== $step['fields'] ) );
	}

	/**
	 * Drops components over their `max` or sharing a `group`.
	 *
	 * @param array $items Components, in order.
	 * @param array $seen  Components kept so far (shared between calls).
	 *
	 * @return array
	 */
	private function limits( array $items, array &$seen = [] ): array {
		$kept = [];

		foreach ( $items as $item ) {
			$problem = $this->limit_problem( $item['component'], $seen );

			if ( null !== $problem ) {
				$this->warnings[] = $problem;
				continue;
			}

			$seen[] = $item['component'];
			$kept[] = $item;
		}

		return $kept;
	}

	/**
	 * Why one more `$component` doesn't fit next to `$existing`, or null.
	 *
	 * @param string   $component Component name.
	 * @param string[] $existing  Components already on the form.
	 *
	 * @return string|null
	 */
	public function limit_problem( string $component, array $existing ): ?string {
		$entry = $this->catalog['components'][ $component ] ?? null;

		if ( null === $entry ) {
			return null;
		}

		$count = count( array_keys( $existing, $component, true ) );
		$max   = 'pinned' === $entry['kind'] ? 1 : $entry['max'];

		if ( $max > 0 && $count >= $max ) {
			return 1 === $max
				/* translators: %s: component name. */
				? sprintf( __( 'A form can have only one %s, so the extra one was left out.', 'epicforms' ), $component )
				/* translators: 1: number, 2: component name. */
				: sprintf( __( 'A form can have at most %1$d %2$s, so the extra one was left out.', 'epicforms' ), $max, $component );
		}

		if ( '' !== $entry['group'] ) {
			foreach ( $existing as $other ) {
				if ( $other !== $component && ( $this->catalog['components'][ $other ]['group'] ?? '' ) === $entry['group'] ) {
					/* translators: 1: component left out, 2: component already on the form. */
					return sprintf( __( '%1$s was left out: the form already has %2$s, and only one of them is allowed.', 'epicforms' ), $component, $other );
				}
			}
		}

		return null;
	}

	// ---------------------------------------------------------------------
	// Components and values
	// ---------------------------------------------------------------------

	/**
	 * Resolves a model's component name to a catalog name of that kind.
	 *
	 * @param mixed  $name Name as sent.
	 * @param string $kind Kind.
	 *
	 * @return string|null
	 */
	public function resolve( $name, string $kind ): ?string {
		if ( ! is_string( $name ) || '' === trim( $name ) ) {
			return null;
		}

		$components = Epicformbuilder_Services_AI_Catalog::of_kind( $this->catalog, $kind );
		$name       = trim( $name );

		if ( isset( $components[ $name ] ) ) {
			return $name;
		}

		$key = Epicformbuilder_Services_AI_Catalog::key( $name );

		foreach ( $components as $candidate => $entry ) {
			if ( Epicformbuilder_Services_AI_Catalog::key( $candidate ) === $key ) {
				return $candidate;
			}
		}

		foreach ( $components as $candidate => $entry ) {
			if ( in_array( $key, $entry['aliases'], true ) ) {
				return $candidate;
			}
		}

		return null;
	}

	/**
	 * A component the model described: `[ component => name ] + properties`,
	 * or null (with a warning) when it can't be used.
	 *
	 * @param mixed  $raw           Component as sent.
	 * @param string $kind          Kind.
	 * @param string $where         Where it was, for warnings.
	 * @param bool   $adding        Whether it is being added (so it must be addable).
	 * @param bool   $allow_builtin Whether a non-addable component may appear anyway (a new form's built-in messages).
	 *
	 * @return array|null
	 */
	private function component( $raw, string $kind, string $where, bool $adding, bool $allow_builtin = false ): ?array {
		if ( ! is_array( $raw ) ) {
			return null;
		}

		$sent = $raw['component'] ?? ( $raw['type'] ?? ( $raw['name'] ?? null ) );
		$name = $this->resolve( $sent, $kind );

		if ( null === $name ) {
			/* translators: 1: where in the reply, 2: component name. */
			$this->warnings[] = sprintf( __( '%1$s: "%2$s" isn’t something this site’s forms have, so it was left out.', 'epicforms' ), $where, is_scalar( $sent ) ? (string) $sent : '?' );

			return null;
		}

		$entry = $this->catalog['components'][ $name ];

		if ( $adding && ! $entry['addable'] && ! $allow_builtin ) {
			/* translators: %s: component name. */
			$this->warnings[] = sprintf( __( '%s can’t be added by the assistant; add it from the editor’s panels.', 'epicforms' ), $name );

			return null;
		}

		$values = $raw;

		if ( is_array( $raw['properties'] ?? null ) && ! isset( $entry['props']['properties'] ) ) {
			$values = $raw['properties'] + $raw;
		}

		return [ 'component' => $name ] + $this->props( $values, $entry['props'] );
	}

	/**
	 * The values of `$values` that `$props` declares, each of its type.
	 *
	 * @param array $values Values as sent.
	 * @param array $props  Property => schema.
	 *
	 * @return array
	 */
	private function props( array $values, array $props ): array {
		$out = [];

		foreach ( $props as $prop => $schema ) {
			if ( ! array_key_exists( $prop, $values ) || null === $values[ $prop ] ) {
				continue;
			}

			$value = self::coerce( $values[ $prop ], $schema );

			if ( null === $value ) {
				continue;
			}

			if ( 'tag' === $prop ) {
				$value = (string) preg_replace( '/[^\w-]/', '', ltrim( (string) $value, '#' ) );
			}

			$out[ $prop ] = $value;
		}

		return $out;
	}

	/**
	 * A value as the schema declares it, or null when it can't be.
	 *
	 * @param mixed $value  Value.
	 * @param array $schema JSON-schema fragment.
	 *
	 * @return mixed
	 */
	public static function coerce( $value, array $schema ) {
		$type = $schema['type'] ?? 'string';
		$type = is_array( $type ) ? (string) reset( $type ) : (string) $type;
		$out  = null;

		switch ( $type ) {
			case 'string':
				if ( is_string( $value ) || is_int( $value ) || is_float( $value ) ) {
					$out = mb_substr( (string) $value, 0, self::MAX_TEXT );
					$out = 'html' === ( $schema['format'] ?? '' ) ? wp_kses_post( $out ) : trim( $out );

					if ( 'uri' === ( $schema['format'] ?? '' ) && 1 !== preg_match( '#^https?://[^\s/$.?\#][^\s]*$#i', $out ) ) {
						$out = null;
					}
				}
				break;

			case 'boolean':
				$out = is_bool( $value ) ? $value : ( is_scalar( $value ) ? filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE ) : null );
				break;

			case 'integer':
				if ( is_int( $value ) ) {
					$out = $value;
				} elseif ( is_float( $value ) || ( is_string( $value ) && is_numeric( trim( $value ) ) ) ) {
					$out = (int) round( (float) $value );
				}
				break;

			case 'number':
				if ( is_int( $value ) || is_float( $value ) ) {
					$out = $value;
				} elseif ( is_string( $value ) && is_numeric( trim( $value ) ) ) {
					$out = (float) $value;
				}
				break;

			case 'array':
				if ( is_array( $value ) && array_values( $value ) === $value ) {
					$out = [];

					foreach ( $value as $item ) {
						$item = is_array( $schema['items'] ?? null ) ? self::coerce( $item, $schema['items'] ) : $item;

						if ( null !== $item ) {
							$out[] = $item;
						}
					}
				}
				break;

			case 'object':
				if ( is_array( $value ) && ( [] === $value || array_values( $value ) !== $value ) ) {
					if ( ! is_array( $schema['properties'] ?? null ) ) {
						$out = $value;
						break;
					}

					$out = [];

					foreach ( $schema['properties'] as $prop => $prop_schema ) {
						if ( array_key_exists( $prop, $value ) && null !== $value[ $prop ] && is_array( $prop_schema ) ) {
							$coerced = self::coerce( $value[ $prop ], $prop_schema );

							if ( null !== $coerced ) {
								$out[ $prop ] = $coerced;
							}
						}
					}

					foreach ( (array) ( $schema['required'] ?? [] ) as $required ) {
						if ( ! array_key_exists( $required, $out ) ) {
							return null;
						}
					}
				}
				break;
		}

		if ( null !== $out && isset( $schema['enum'] ) && ! in_array( $out, (array) $schema['enum'], true ) ) {
			return null;
		}

		return $out;
	}

	/**
	 * A plain string, trimmed and cut to a length.
	 *
	 * @param mixed $value Value.
	 * @param int   $max   Most characters.
	 *
	 * @return string
	 */
	private static function string( $value, int $max ): string {
		return is_scalar( $value ) && ! is_bool( $value ) ? trim( mb_substr( wp_strip_all_tags( (string) $value ), 0, $max ) ) : '';
	}

	// ---------------------------------------------------------------------
	// Operations
	// ---------------------------------------------------------------------

	/**
	 * The operations that can be applied, each `[ action => name ] + params`.
	 *
	 * @param array $raw  Operations as sent.
	 * @param array $form The form they apply to.
	 *
	 * @return array
	 */
	private function operations( array $raw, array $form ): array {
		$out = [];

		foreach ( array_slice( array_values( $raw ), 0, self::MAX_OPERATIONS ) as $n => $op ) {
			$where = sprintf( 'Change %d', $n + 1 );

			if ( ! is_array( $op ) ) {
				/* translators: %s: "Change 2". */
				$this->warnings[] = sprintf( __( '%s wasn’t a change the editor can apply, so it was left out.', 'epicforms' ), $where );
				continue;
			}

			$checked = $this->operation( $op, $form, $where );

			if ( null !== $checked ) {
				$out[] = $checked;
			}
		}

		return $out;
	}

	/**
	 * One operation, or null (with a warning).
	 *
	 * @param array  $op    Operation as sent.
	 * @param array  $form  Form it applies to.
	 * @param string $where Where it was, for warnings.
	 *
	 * @return array|null
	 */
	private function operation( array $op, array $form, string $where ): ?array {
		$sent = $op['action'] ?? ( $op['op'] ?? ( $op['operation'] ?? null ) );
		$name = is_string( $sent ) ? strtolower( trim( $sent ) ) : '';
		$name = self::OPERATION_ALIASES[ $name ] ?? $name;
		$def  = $this->catalog['operations'][ $name ] ?? null;

		if ( null === $def ) {
			/* translators: 1: "Change 2", 2: operation name. */
			$this->warnings[] = sprintf( __( '%1$s ("%2$s") isn’t a change the editor can apply, so it was left out.', 'epicforms' ), $where, is_scalar( $sent ) ? (string) $sent : '?' );

			return null;
		}

		if ( is_array( $op['params'] ?? null ) && ! isset( $def['params']['params'] ) ) {
			$op = $op['params'] + $op;
		}

		$out = [ 'action' => $name ];

		foreach ( $def['params'] as $param => $schema ) {
			if ( ! array_key_exists( $param, $op ) || null === $op[ $param ] ) {
				continue;
			}

			if ( isset( $schema['x-component'] ) ) {
				$value = $this->component( $op[ $param ], (string) $schema['x-component'], "{$where} ({$name})", true );
			} elseif ( isset( $schema['x-target'] ) ) {
				$value = $this->target_props( $op, (string) $schema['x-target'], $form, $op[ $param ] );
			} else {
				$value = self::coerce( $op[ $param ], $schema );
			}

			if ( null !== $value ) {
				$out[ $param ] = $value;
			}
		}

		foreach ( $def['required'] as $required ) {
			if ( ! array_key_exists( $required, $out ) || [] === $out[ $required ] ) {
				/* translators: 1: "Change 2", 2: operation name, 3: parameter name. */
				$this->warnings[] = sprintf( __( '%1$s (%2$s) was left out: it had no usable %3$s.', 'epicforms' ), $where, $name, $required );

				return null;
			}
		}

		return $out;
	}

	/**
	 * Properties for an existing field (`x-target` field: by step_index and
	 * field_index) or action (by field_index), checked against that
	 * component's catalog properties. Null when the target can't be found or
	 * is a component the assistant doesn't know.
	 *
	 * @param array  $op     Operation.
	 * @param string $target `field` or `action`.
	 * @param array  $form   Form it applies to.
	 * @param mixed  $values Properties as sent.
	 *
	 * @return array|null
	 */
	private function target_props( array $op, string $target, array $form, $values ): ?array {
		if ( ! is_array( $values ) ) {
			return null;
		}

		$index = self::coerce( $op['field_index'] ?? null, [ 'type' => 'integer' ] );

		if ( 'field' === $target ) {
			$step  = self::coerce( $op['step_index'] ?? 0, [ 'type' => 'integer' ] );
			$items = $form['steps'][ $step ?? 0 ]['fields'] ?? [];
		} else {
			$items = $form['actions'] ?? [];
		}

		$item      = is_int( $index ) && is_array( $items ) && isset( $items[ $index ] ) && is_array( $items[ $index ] ) ? $items[ $index ] : null;
		$component = null === $item ? '' : (string) ( $item['component'] ?? '' );
		$entry     = $this->catalog['components'][ $component ] ?? null;

		if ( null === $entry ) {
			return null;
		}

		$props = $this->props( $values, $entry['props'] );

		return [] === $props ? null : $props;
	}
}
