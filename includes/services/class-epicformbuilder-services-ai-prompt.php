<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-services-ai-catalog.php';

/**
 * Writes the AI Assistant's request: the system prompt, the user message
 * (current form, conversation, new request) and the JSON schema of the
 * reply, all from the catalog.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_AI_Prompt {

	/**
	 * Messages of the conversation sent along, newest last.
	 */
	const MAX_MESSAGES = 20;

	/**
	 * Characters kept of one message.
	 */
	const MAX_MESSAGE_LENGTH = 4000;

	/**
	 * The system prompt.
	 *
	 * @param array $catalog Catalog.
	 *
	 * @return string
	 */
	public static function system( array $catalog ): string {
		$lines   = [];
		$lines[] = 'You are the AI Assistant inside Epic Forms, a WordPress form builder. You help the site owner create and edit forms. Always answer in the language the user writes in.';
		$lines[] = '';
		$lines[] = 'REPLY FORMAT';
		$lines[] = 'Reply with exactly one JSON object and nothing else (no Markdown code fences):';
		$lines[] = '{"type": "text" | "form" | "update", "message": string, "form": object or null, "operations": array}';
		$lines[] = '- "text": answer a question about the form, or ask one short clarifying question. "form" is null, "operations" is [].';
		$lines[] = '- "form": a brand-new form in "form". It replaces the current form, so only use it when the user asks for a new form. "operations" may hold changes to that NEW form that "form" itself cannot express (for example conditional logic), numbered by the new form\'s steps and fields.';
		$lines[] = '- "update": change the current form with "operations", applied in order. "form" is null.';
		$lines[] = '- "message": a short, friendly summary of what you did, or your question. Plain text; **bold** and "- " bullet lists are allowed.';
		$lines[] = '';
		$lines[] = 'RULES';
		$lines[] = '- To answer a question about the current form, use the CURRENT FORM listing; never invent fields.';
		$lines[] = '- Never use "form" to change an existing form: use "update" with operations.';
		$lines[] = '- Ask a short clarifying question (type "text") before building when the request is ambiguous: "name" could be one Full name field or First + Last name; a choice field without its choices; a notification without an email address; a redirect without an address; vague requests like "improve it". Offer a sensible default the user can accept with "yes". Do not over-ask when the request is clear.';
		$lines[] = '- Fields are what visitors fill in; actions run after a submission (emails, redirect, alerts) or guard the form (spam checks). "Add an email field" is a field; "send me an email" is a Notification action.';
		$lines[] = '- Every form has exactly one Submit button, at the end of the last step. A form starts with three built-in messages (success, failure, processing): they can be changed, never added or removed.';
		$lines[] = '- Notification.to is the owner\'s real email address. Autoresponder.to (the confirmation email) is the #tag of the form\'s Email field, e.g. "#email", never a literal address.';
		$lines[] = '- Email bodies are HTML. {{#tag}} inserts a field\'s answer (tags appear as "tag: #name" in CURRENT FORM; give fields a "tag" when you create them so emails can use it) and {{#submission}} inserts every answer as a table. Include {{#submission}} in new notification and confirmation emails unless asked otherwise.';
		$lines[] = '- Never invent API keys, secrets, bot tokens, chat IDs or webhook addresses. Telegram, Slack or Discord alerts can be added without them; say the owner must add them in the action\'s settings before publishing. A Spam check uses the site\'s keys from Settings → Spam protection, never keys in the form.';
		$lines[] = '- A form has at most one Spam check action.';
		$lines[] = '- Use only the components and properties listed below, with exactly these names. Leave out properties you don\'t need: defaults apply.';
		$lines[] = '- Layout: a 12-column grid; every field is full width unless update_layout puts fields side by side.';

		foreach ( $catalog['instructions'] as $instruction ) {
			$lines[] = '- ' . trim( $instruction );
		}

		$lines[] = '';
		$lines[] = 'FORM FORMAT (type "form")';
		$lines[] = '{"title": string, "description": string, "steps": [{"title": string, "description": string, "fields": [field, ...]}], "actions": [action, ...], "pinned": [component, ...], "tracking": {"dataLayer": bool, "gtag": bool, "metaPixel": bool, "event": string} or null}';
		$lines[] = 'A field, action or pinned component is {"component": name, ...its properties}. Fields are listed in display order.';
		$lines[] = ( [] === Epicformbuilder_Services_AI_Catalog::of_kind( $catalog, 'pinned' ) )
			? 'Forms have one step: put every field on steps[0].'
			: 'Use one step unless the user asks for a multi-step form (see the pinned components).';

		$lines[] = '';
		$lines[] = 'OPERATIONS (type "update", or after a new form)';
		$lines[] = 'Each operation is {"action": name, ...its parameters}. step_index, field_index and every other number refer to the form as CURRENT FORM shows it (for a new form: as "form" lists it), before any of the operations in your reply run. step_index defaults to 0.';

		foreach ( $catalog['operations'] as $name => $operation ) {
			$params = [];

			foreach ( $operation['params'] as $param => $schema ) {
				$params[] = $param . ( in_array( $param, $operation['required'], true ) ? '' : '?' ) . self::describe_param( $schema );
			}

			$lines[] = "- {$name}: {$operation['description']}. Parameters: " . ( [] === $params ? 'none' : implode( '; ', $params ) );
		}

		// A property described the same way everywhere is explained once, then only named.
		$seen = [];

		foreach ( $catalog['components'] as $component ) {
			foreach ( $component['props'] as $prop => $schema ) {
				$described                   = self::describe_param( $schema );
				$seen[ $prop ][ $described ] = ( $seen[ $prop ][ $described ] ?? 0 ) + 1;
			}
		}

		$glossary = [];

		foreach ( $seen as $prop => $counts ) {
			arsort( $counts );
			$glossary[ $prop ] = (string) array_key_first( $counts );
		}

		$lines[] = '';
		$lines[] = 'PROPERTIES (as named in the component lists below; a list entry with its own description overrides this)';

		foreach ( $glossary as $prop => $description ) {
			$lines[] = "- {$prop}{$description}";
		}

		foreach ( [
			'field'  => 'FIELD COMPONENTS',
			'action' => 'ACTION COMPONENTS',
			'pinned' => 'PINNED COMPONENTS (outside the steps, at most one each, in "pinned")',
		] as $kind => $heading ) {
			$components = Epicformbuilder_Services_AI_Catalog::of_kind( $catalog, $kind );

			if ( [] === $components ) {
				continue;
			}

			$lines[] = '';
			$lines[] = $heading;

			foreach ( $components as $name => $component ) {
				$line = "- {$name}: {$component['description']}.";

				if ( ! $component['addable'] ) {
					$line .= ' Can only be changed, not added or removed.';
				}

				if ( $component['last'] ) {
					$line .= ' Always on the last step.';
				}

				if ( 1 === $component['max'] && $component['addable'] ) {
					$line .= ' At most one per form.';
				} elseif ( $component['max'] > 1 ) {
					$line .= " At most {$component['max']} per form.";
				}

				if ( '' !== $component['note'] ) {
					$line .= ' ' . $component['note'];
				}

				$props = [];

				foreach ( $component['props'] as $prop => $schema ) {
					$described = self::describe_param( $schema );
					$props[]   = $prop . ( $described === $glossary[ $prop ] ? '' : $described );
				}

				if ( [] !== $props ) {
					$line .= ' Properties: ' . implode( ', ', $props );
				}

				$lines[] = $line;
			}
		}

		return implode( "\n", $lines );
	}

	/**
	 * A parameter's type and description, for the prompt.
	 *
	 * @param array $schema Schema fragment.
	 *
	 * @return string
	 */
	private static function describe_param( array $schema ): string {
		$type = (string) $schema['type'];

		if ( isset( $schema['x-component'] ) ) {
			$type = $schema['x-component'] . ' object';
		} elseif ( 'array' === $type && isset( $schema['items']['type'] ) ) {
			$type = 'array of ' . ( 'object' === $schema['items']['type'] && isset( $schema['items']['properties'] )
				? '{' . implode( ', ', array_keys( $schema['items']['properties'] ) ) . '}'
				: $schema['items']['type'] );
		}

		if ( isset( $schema['enum'] ) ) {
			$type = 'one of ' . implode( ', ', array_map( 'strval', (array) $schema['enum'] ) );
		} elseif ( isset( $schema['items']['enum'] ) ) {
			$type .= ' from ' . implode( ', ', array_map( 'strval', (array) $schema['items']['enum'] ) );
		}

		$description = isset( $schema['description'] ) && '' !== $schema['description'] ? ', ' . $schema['description'] : '';

		return " ({$type}{$description})";
	}

	/**
	 * The user message: the current form, the conversation so far, the new
	 * request.
	 *
	 * @param array      $messages Conversation (role, content), newest last.
	 * @param array|null $form     Current form.
	 *
	 * @return string
	 */
	public static function user( array $messages, ?array $form ): string {
		$request = array_pop( $messages );
		$out     = "CURRENT FORM\n" . self::describe_form( $form ) . "\n";

		if ( [] !== $messages ) {
			$out .= "\nCONVERSATION SO FAR\n";

			foreach ( $messages as $message ) {
				$out .= ( 'assistant' === $message['role'] ? 'Assistant: ' : 'User: ' ) . $message['content'] . "\n";
			}
		}

		return $out . "\nUSER REQUEST\n" . ( $request['content'] ?? '' );
	}

	/**
	 * Keeps the last MAX_MESSAGES `{ role, content }` messages with text,
	 * role user or assistant, each cut to MAX_MESSAGE_LENGTH. The last one
	 * must be the user's.
	 *
	 * @param mixed $messages Messages as posted.
	 *
	 * @return array
	 */
	public static function messages( $messages ): array {
		$clean = [];

		foreach ( is_array( $messages ) ? $messages : [] as $message ) {
			$content = is_array( $message ) && is_string( $message['content'] ?? null ) ? trim( $message['content'] ) : '';

			if ( '' === $content ) {
				continue;
			}

			$clean[] = [
				'role'    => 'assistant' === ( $message['role'] ?? '' ) ? 'assistant' : 'user',
				'content' => mb_substr( $content, 0, self::MAX_MESSAGE_LENGTH ),
			];
		}

		while ( [] !== $clean && 'user' !== end( $clean )['role'] ) {
			array_pop( $clean );
		}

		return array_slice( $clean, -self::MAX_MESSAGES );
	}

	/**
	 * A plain-text listing of the form, with the numbers operations use.
	 *
	 * @param array|null $form Form JSON.
	 *
	 * @return string
	 */
	public static function describe_form( ?array $form ): string {
		$steps = is_array( $form['steps'] ?? null ) ? array_values( $form['steps'] ) : [];
		$count = array_sum( array_map( static fn( $s ) => is_array( $s['fields'] ?? null ) ? count( $s['fields'] ) : 0, $steps ) );

		if ( null === $form || ( 0 === $count && [] === ( $form['actions'] ?? [] ) ) ) {
			return 'The form is empty.';
		}

		$out = 'Title: "' . self::flat( $form['title'] ?? '' ) . "\"\n";

		if ( '' !== self::flat( $form['description'] ?? '' ) ) {
			$out .= 'Description: "' . self::flat( $form['description'] ) . "\"\n";
		}

		foreach ( $steps as $s => $step ) {
			$fields = is_array( $step['fields'] ?? null ) ? array_values( $step['fields'] ) : [];
			$rows   = self::rows( $step, $fields );
			$out   .= "\nStep {$s}: \"" . self::flat( $step['title'] ?? '' ) . "\"\n";

			if ( [] === $fields ) {
				$out .= "  (no fields)\n";
			}

			foreach ( $fields as $f => $field ) {
				$out .= "  [{$f}] " . self::describe_component( is_array( $field ) ? $field : [] ) . ( $rows[ $f ] ?? '' ) . "\n";
			}
		}

		$actions = is_array( $form['actions'] ?? null ) ? array_values( $form['actions'] ) : [];

		if ( [] !== $actions ) {
			$out .= "\nActions:\n";

			foreach ( $actions as $a => $action ) {
				$action = is_array( $action ) ? $action : [];
				$out   .= "  [{$a}] " . self::describe_component( $action ) . ( empty( $action['active'] ) && isset( $action['active'] ) ? ' [off]' : '' ) . "\n";
			}
		}

		$pinned = is_array( $form['pinned'] ?? null ) ? $form['pinned'] : [];

		if ( [] !== $pinned ) {
			$out .= "\nPinned: " . implode( ', ', array_map( static fn( $p ) => is_array( $p ) ? (string) ( $p['component'] ?? '?' ) : '?', $pinned ) ) . "\n";
		}

		if ( is_array( $form['tracking'] ?? null ) ) {
			$t    = Epicformbuilder_Models_Form_Json_Tracking::sanitize( $form['tracking'] );
			$out .= sprintf(
				"\nConversion tracking: dataLayer %s, gtag %s, Meta Pixel %s, event \"%s\"\n",
				$t['dataLayer'] ? 'on' : 'off',
				$t['gtag'] ? 'on' : 'off',
				$t['metaPixel'] ? 'on' : 'off',
				'' === $t['event'] ? Epicformbuilder_Models_Form_Json_Tracking::DEFAULT_EVENT : $t['event']
			);
		}

		/**
		 * Filters the AI Assistant's listing of the current form.
		 *
		 * Append what an add-on keeps on the form that the model should know
		 * about (rules, settings), using the same step and field numbers.
		 *
		 * @since 1.2.0
		 *
		 * @param string $listing The listing.
		 * @param array  $form    The form JSON.
		 */
		return (string) apply_filters( 'epicforms_ai_form_summary', rtrim( $out ), $form );
	}

	/**
	 * " (row with [1, 2], width 6/12)" notes for fields sharing a row.
	 *
	 * @param array $step   Step.
	 * @param array $fields Its fields.
	 *
	 * @return array<int, string> field number => note.
	 */
	private static function rows( array $step, array $fields ): array {
		$layout = [];

		foreach ( is_array( $step['layout'] ?? null ) ? $step['layout'] : [] as $item ) {
			if ( is_array( $item ) && isset( $item['i'] ) ) {
				$layout[ (string) $item['i'] ] = $item;
			}
		}

		$by_row = [];
		$row_of = [];

		foreach ( $fields as $f => $field ) {
			$id           = is_array( $field ) ? (string) ( $field['id'] ?? '' ) : '';
			$y            = isset( $layout[ $id ]['y'] ) ? (int) $layout[ $id ]['y'] : PHP_INT_MAX - $f;
			$by_row[ $y ] = array_merge( $by_row[ $y ] ?? [], [ $f ] );
			$row_of[ $f ] = $y;
		}

		$notes = [];

		foreach ( $fields as $f => $field ) {
			$peers = array_values( array_diff( $by_row[ $row_of[ $f ] ], [ $f ] ) );

			if ( [] === $peers ) {
				continue;
			}

			$id          = is_array( $field ) ? (string) ( $field['id'] ?? '' ) : '';
			$width       = min( 12, (int) ( $layout[ $id ]['w'] ?? 12 ) );
			$notes[ $f ] = ' (same row as [' . implode( ', ', $peers ) . "], width {$width}/12)";
		}

		return $notes;
	}

	/**
	 * One line about a field or action.
	 *
	 * @param array $item Component.
	 *
	 * @return string
	 */
	private static function describe_component( array $item ): string {
		$out = (string) ( $item['component'] ?? '?' ) . ': "' . self::flat( $item['label'] ?? '' ) . '"';

		if ( ! empty( $item['required'] ) ) {
			$out .= ' [required]';
		}

		foreach ( [ 'placeholder', 'hint', 'confirm', 'to', 'replyTo', 'subject', 'url', 'message', 'currency', 'mask' ] as $key ) {
			$value = self::flat( $item[ $key ] ?? '' );

			// A confirmation email stores the bare tag of the Email field it replies to.
			if ( 'to' === $key && 'Autoresponder' === ( $item['component'] ?? '' ) && '' !== $value ) {
				$value = '#' . ltrim( $value, '#' );
			}

			if ( '' !== $value ) {
				$out .= " - {$key}: \"" . mb_substr( $value, 0, 120 ) . '"';
			}
		}

		foreach ( [ 'text', 'legal', 'body' ] as $key ) {
			$value = self::flat( self::plain( is_string( $item[ $key ] ?? null ) ? $item[ $key ] : '' ) );

			if ( '' !== $value ) {
				$out .= " - {$key}: \"" . mb_substr( $value, 0, 80 ) . ( mb_strlen( $value ) > 80 ? '...' : '' ) . '"';
			}
		}

		if ( is_array( $item['options'] ?? null ) && [] !== $item['options'] ) {
			$labels = array_map(
				static fn( $o ) => is_array( $o )
					? (string) ( $o['label'] ?? '?' ) . ( isset( $o['amount'] ) ? ' (' . ( is_string( $o['currency'] ?? null ) && '' !== $o['currency'] ? $o['currency'] . ' ' : '' ) . $o['amount'] . ')' : '' )
					: ( is_scalar( $o ) ? (string) $o : '?' ),
				array_slice( $item['options'], 0, 30 )
			);
			$out   .= ' - options: [' . implode( ', ', $labels ) . ']';
		}

		if ( is_string( $item['tag'] ?? null ) && '' !== $item['tag'] ) {
			$out .= ' - tag: #' . $item['tag'];
		}

		return $out;
	}

	/**
	 * HTML as plain text: blocks and line breaks become spaces, a tag
	 * mention (`<span class="mention" data-id="email">`) reads `#email`.
	 *
	 * @param string $html HTML.
	 *
	 * @return string
	 */
	private static function plain( string $html ): string {
		$text = wp_strip_all_tags( (string) preg_replace( '#<br\s*/?>|</(p|div|li|h[1-6])>#i', ' ', $html ) );

		return str_replace( "\u{FEFF}", '', html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	/**
	 * A value as one line of text.
	 *
	 * @param mixed $value Value.
	 *
	 * @return string
	 */
	private static function flat( $value ): string {
		return is_scalar( $value ) ? trim( (string) preg_replace( '/\s+/', ' ', (string) $value ) ) : '';
	}

	/**
	 * JSON schema of the reply object. Optional values are left out of
	 * `required` (models that need every key get null or [] for them).
	 *
	 * @param array $catalog Catalog.
	 *
	 * @return array
	 */
	public static function schema( array $catalog ): array {
		$field  = self::component_schema( $catalog, 'field' );
		$action = self::component_schema( $catalog, 'action' );
		$pinned = self::component_schema( $catalog, 'pinned' );
		$text   = [ 'type' => 'string' ];

		$step = [
			'type'                 => 'object',
			'properties'           => [
				'title'       => $text,
				'description' => $text,
				'fields'      => [
					'type'  => 'array',
					'items' => $field,
				],
			],
			'required'             => [ 'fields' ],
			'additionalProperties' => false,
		];

		$form = [
			'type'                 => [ 'object', 'null' ],
			'properties'           => [
				'title'       => $text,
				'description' => $text,
				'steps'       => [
					'type'  => 'array',
					'items' => $step,
				],
				'actions'     => [
					'type'  => 'array',
					'items' => $action,
				],
				'tracking'    => [
					'type'       => [ 'object', 'null' ],
					'properties' => [
						'dataLayer' => [ 'type' => 'boolean' ],
						'gtag'      => [ 'type' => 'boolean' ],
						'metaPixel' => [ 'type' => 'boolean' ],
						'event'     => $text,
					],
				],
			],
			'required'             => [ 'title', 'steps' ],
			'additionalProperties' => false,
		];

		if ( null !== $pinned ) {
			$form['properties']['pinned'] = [
				'type'  => 'array',
				'items' => $pinned,
			];
		}

		$params = [];

		foreach ( $catalog['operations'] as $operation ) {
			foreach ( $operation['params'] as $param => $schema ) {
				if ( isset( $params[ $param ] ) ) {
					continue;
				}

				$kind             = $schema['x-component'] ?? null;
				$params[ $param ] = 'field' === $kind ? $field : ( 'action' === $kind ? $action : self::plain_schema( $schema ) );
			}
		}

		$params['action'] = [
			'type' => 'string',
			'enum' => array_keys( $catalog['operations'] ),
		];

		return [
			'type'                 => 'object',
			'properties'           => [
				'type'       => [
					'type' => 'string',
					'enum' => [ 'text', 'form', 'update' ],
				],
				'message'    => $text,
				'form'       => $form,
				'operations' => [
					'type'  => 'array',
					'items' => [
						'type'       => 'object',
						'properties' => $params,
						'required'   => [ 'action' ],
					],
				],
			],
			'required'             => [ 'type', 'message', 'form', 'operations' ],
			'additionalProperties' => false,
		];
	}

	/**
	 * Schema of one kind's component object: `component` plus every
	 * property of every component of that kind. Null when there is none.
	 *
	 * @param array  $catalog Catalog.
	 * @param string $kind    Kind.
	 *
	 * @return array|null
	 */
	private static function component_schema( array $catalog, string $kind ): ?array {
		$components = Epicformbuilder_Services_AI_Catalog::of_kind( $catalog, $kind );

		if ( [] === $components ) {
			return null;
		}

		$props = [
			'component' => [
				'type' => 'string',
				'enum' => array_keys( $components ),
			],
		];

		foreach ( $components as $component ) {
			foreach ( $component['props'] as $prop => $schema ) {
				$props[ $prop ] = $props[ $prop ] ?? self::plain_schema( $schema );
			}
		}

		return [
			'type'       => 'object',
			'properties' => $props,
			'required'   => [ 'component' ],
		];
	}

	/**
	 * A catalog schema fragment as plain JSON schema (no descriptions: the
	 * prompt has them; no `format` or `x-` keys).
	 *
	 * @param array $schema Fragment.
	 *
	 * @return array
	 */
	private static function plain_schema( array $schema ): array {
		$out = [ 'type' => $schema['type'] ];

		if ( isset( $schema['enum'] ) ) {
			$out['enum'] = array_values( (array) $schema['enum'] );
		}

		if ( isset( $schema['items'] ) && is_array( $schema['items'] ) ) {
			$out['items'] = self::plain_schema( $schema['items'] );
		}

		if ( isset( $schema['properties'] ) && is_array( $schema['properties'] ) ) {
			$out['properties'] = array_map( [ self::class, 'plain_schema' ], array_filter( $schema['properties'], 'is_array' ) );

			if ( isset( $schema['required'] ) ) {
				$out['required'] = array_values( (array) $schema['required'] );
			}
		}

		return $out;
	}
}
