<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the AI Assistant may build forms with: components, the edit
 * operations it may send, and extra rules for the system prompt.
 *
 * The catalog drives everything on the server side: the system prompt, the
 * JSON schema of the reply, and the checks every reply goes through before
 * the editor sees it (only catalog components and properties, values of the
 * declared type, the per-form limits). An add-on extends it with the
 * `epicforms_ai_catalog` filter.
 *
 * Component entry (`components` is name => entry, name = the stored
 * component key):
 *  - `kind`        `field` | `action` | `pinned` (a form-level component outside the step grid);
 *  - `description` one line for the model;
 *  - `props`       property => JSON-schema fragment (`type` string|boolean|integer|number|array|object,
 *                  `description`, optional `enum`, `items`, `properties`, `format` `html`): the
 *                  properties the AI may set, named as the form JSON stores them;
 *  - `aliases`     other names the model may use (matched ignoring case, spaces, `-` and `_`);
 *  - `addable`     whether the AI may add it (false: it may only change one already there);
 *  - `max`         at most this many per form (0 = no limit);
 *  - `group`       at most one component of this group per form (e.g. `captcha`);
 *  - `last`        it must sit on the last step (it submits the form);
 *  - `steps`       (pinned) the component turns the form into a multi-step form and needs at least
 *                  this many steps;
 *  - `note`        an extra sentence for the model;
 *  - `defaults`    (add-ons) what a new one starts with when a form is built outside the editor
 *                  (AI agents through the Abilities API): `properties` and optional `layout`
 *                  {h, minH}, the same shape as the editor part's `defaults`. Core's own come from
 *                  the editor's defaults file (Epicformbuilder_Services_Form_Defaults).
 *
 * Operation entry (`operations` is name => entry): `description`, `params`
 * (param => JSON-schema fragment; `x-component` `field` | `action` marks a
 * component definition, `x-target` `field` | `action` the properties of the
 * field or action the operation's `step_index` / `field_index` name),
 * `required` (param names). The editor applies core's
 * operations itself; an add-on that adds one also registers how the editor
 * applies it (the `aiOperations` admin slot).
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_AI_Catalog {

	/**
	 * Component kinds.
	 */
	const KINDS = [ 'field', 'action', 'pinned' ];

	/**
	 * Field types a File field can be limited to (the editor's choices).
	 */
	const FILE_TYPES = [ 'image/*', 'application/pdf', '.doc', '.docx', '.xls', '.xlsx', '.ppt', '.pptx', '.odt', '.ods', 'text/plain', '.csv', '.rtf', '.zip', 'audio/*', 'video/*' ];

	/**
	 * The filtered, cleaned catalog.
	 *
	 * @return array{components: array, operations: array, instructions: string[]}
	 */
	public static function get(): array {
		/**
		 * Filters what the AI Assistant may build forms with.
		 *
		 * Add components (`components`, name => entry), edit operations
		 * (`operations`, name => entry) and sentences for the system prompt
		 * (`instructions`). See Epicformbuilder_Services_AI_Catalog for the
		 * entry shapes. Only add what this site can use: an add-on's
		 * component belongs here only while the add-on provides it.
		 *
		 * @since 1.2.0
		 *
		 * @param array $catalog `components`, `operations`, `instructions`.
		 */
		$filtered = apply_filters( 'epicforms_ai_catalog', self::core() );

		return self::clean( is_array( $filtered ) ? $filtered : self::core() );
	}

	/**
	 * Components of one kind.
	 *
	 * @param array  $catalog Catalog.
	 * @param string $kind    `field`, `action` or `pinned`.
	 *
	 * @return array name => entry.
	 */
	public static function of_kind( array $catalog, string $kind ): array {
		return array_filter( $catalog['components'], static fn( $c ) => $kind === $c['kind'] );
	}

	/**
	 * Core's own catalog.
	 *
	 * @return array
	 */
	public static function core(): array {
		return [
			'components'   => self::core_components(),
			'operations'   => self::core_operations(),
			'instructions' => [],
		];
	}

	/**
	 * Keeps well-formed entries only, with every key present.
	 *
	 * @param array $catalog Filtered catalog.
	 *
	 * @return array
	 */
	private static function clean( array $catalog ): array {
		$components = [];

		foreach ( (array) ( $catalog['components'] ?? [] ) as $name => $entry ) {
			if ( ! is_string( $name ) || 1 !== preg_match( '/^[A-Za-z][A-Za-z0-9_]{0,63}$/D', $name ) || ! is_array( $entry ) ) {
				continue;
			}

			$kind = $entry['kind'] ?? '';

			if ( ! in_array( $kind, self::KINDS, true ) ) {
				continue;
			}

			$props = [];

			foreach ( (array) ( $entry['props'] ?? [] ) as $prop => $schema ) {
				if ( is_string( $prop ) && 'component' !== $prop && 'id' !== $prop && is_array( $schema ) && isset( $schema['type'] ) ) {
					$props[ $prop ] = $schema;
				}
			}

			$components[ $name ] = [
				'kind'        => $kind,
				'description' => is_string( $entry['description'] ?? null ) ? $entry['description'] : '',
				'props'       => $props,
				'aliases'     => array_values( array_filter( array_map( [ self::class, 'key' ], array_filter( (array) ( $entry['aliases'] ?? [] ), 'is_string' ) ) ) ),
				'addable'     => array_key_exists( 'addable', $entry ) ? (bool) $entry['addable'] : true,
				'max'         => max( 0, (int) ( $entry['max'] ?? 0 ) ),
				'group'       => is_string( $entry['group'] ?? null ) ? $entry['group'] : '',
				'last'        => ! empty( $entry['last'] ),
				'steps'       => 'pinned' === $kind ? max( 0, (int) ( $entry['steps'] ?? 0 ) ) : 0,
				'note'        => is_string( $entry['note'] ?? null ) ? $entry['note'] : '',
				'defaults'    => [
					'properties' => is_array( $entry['defaults']['properties'] ?? null ) ? $entry['defaults']['properties'] : [],
					'layout'     => is_array( $entry['defaults']['layout'] ?? null ) ? $entry['defaults']['layout'] : [],
				],
			];
		}

		$operations = [];

		foreach ( (array) ( $catalog['operations'] ?? [] ) as $name => $entry ) {
			if ( ! is_string( $name ) || 1 !== preg_match( '/^[a-z][a-z0-9_]{0,63}$/D', $name ) || ! is_array( $entry ) ) {
				continue;
			}

			$params = array_filter( (array) ( $entry['params'] ?? [] ), static fn( $p, $k ) => is_string( $k ) && 'action' !== $k && is_array( $p ), ARRAY_FILTER_USE_BOTH );

			$operations[ $name ] = [
				'description' => is_string( $entry['description'] ?? null ) ? $entry['description'] : '',
				'params'      => $params,
				'required'    => array_values( array_intersect( array_filter( (array) ( $entry['required'] ?? [] ), 'is_string' ), array_keys( $params ) ) ),
			];
		}

		return [
			'components'   => $components,
			'operations'   => $operations,
			'instructions' => array_values( array_filter( (array) ( $catalog['instructions'] ?? [] ), static fn( $i ) => is_string( $i ) && '' !== trim( $i ) ) ),
		];
	}

	/**
	 * A name as aliases are matched: lower case, without spaces, `-` and `_`.
	 *
	 * @param string $name Name.
	 *
	 * @return string
	 */
	public static function key( string $name ): string {
		return strtolower( (string) preg_replace( '/[\s_-]+/', '', $name ) );
	}

	/**
	 * A string property.
	 *
	 * @param string $description What it holds.
	 * @param array  $extra       More schema keys.
	 *
	 * @return array
	 */
	private static function text( string $description, array $extra = [] ): array {
		return [
			'type'        => 'string',
			'description' => $description,
		] + $extra;
	}

	/**
	 * Core's components.
	 *
	 * @return array
	 */
	private static function core_components(): array {
		$label    = self::text( 'Field label' );
		$hint     = self::text( 'Help text shown below the field' );
		$required = [
			'type'        => 'boolean',
			'description' => 'Whether the field must be filled in',
		];
		$tag      = self::text( 'Data tag: a short name (letters, digits, - and _) that emails use as #tag' );
		$options  = [
			'type'        => 'array',
			'items'       => [ 'type' => 'string' ],
			'description' => 'The choices, as plain text',
		];

		$text_like = [
			'label'       => $label,
			'placeholder' => self::text( 'Placeholder text inside the input' ),
			'hint'        => $hint,
			'required'    => $required,
			'tag'         => $tag,
		];
		$simple    = [
			'label'    => $label,
			'hint'     => $hint,
			'required' => $required,
			'tag'      => $tag,
		];
		$choice    = [
			'label'    => $label,
			'options'  => $options,
			'hint'     => $hint,
			'required' => $required,
			'tag'      => $tag,
		];
		$active    = [
			'type'        => 'boolean',
			'description' => 'Whether it runs',
		];
		$name      = self::text( 'Name shown in the Actions list' );
		$body      = self::text( 'Email body (HTML). {{#tag}} inserts a field\'s answer, {{#submission}} all answers as a table', [ 'format' => 'html' ] );

		$field = static fn( string $description, array $props, array $more = [] ): array => [
			'kind'        => 'field',
			'description' => $description,
			'props'       => $props,
		] + $more;

		$action = static fn( string $description, array $props, array $more = [] ): array => [
			'kind'        => 'action',
			'description' => $description,
			'props'       => $props,
		] + $more;

		$captcha = static fn( string $description, array $aliases ): array => $action(
			$description,
			[
				'label'  => $name,
				'active' => $active,
			],
			[
				'aliases' => $aliases,
				'max'     => 1,
				'group'   => 'captcha',
				'note'    => 'Needs the site key and secret, which the owner adds in its settings.',
			]
		);

		$alert = static fn( string $description, string $needs, array $aliases ): array => $action(
			$description,
			[
				'label'   => $name,
				'message' => self::text( 'Message template: #tag inserts a field\'s answer, #submission every answer; empty sends the first few answers' ),
				'active'  => $active,
			],
			[
				'aliases' => $aliases,
				'note'    => "Needs {$needs}, which the owner adds in its settings.",
			]
		);

		$message = static fn( string $description ): array => $action(
			$description,
			[
				'message' => self::text( 'The message text' ),
				'label'   => $name,
			],
			[
				'addable' => false,
				'max'     => 1,
			]
		);

		return [
			// Layout.
			'Title'             => $field(
				'Form title or heading',
				[
					'label' => self::text( 'Title text' ),
					'hint'  => self::text( 'Subtitle shown below the title' ),
				],
				[ 'aliases' => [ 'heading', 'header' ] ]
			),
			'Subtitle'          => $field(
				'Secondary heading or section divider',
				[
					'label' => self::text( 'Subtitle text' ),
					'hint'  => self::text( 'Text shown below it' ),
				],
				[ 'aliases' => [ 'section', 'sectiontitle' ] ]
			),
			'FreeText'          => $field(
				'Block of text for instructions or information between fields',
				[
					'label' => self::text( 'Section title' ),
					'text'  => self::text( 'Body text (plain text or simple HTML)', [ 'format' => 'html' ] ),
				],
				[ 'aliases' => [ 'textblock', 'paragraphtext', 'instructions', 'html' ] ]
			),

			// Basic.
			'Text'              => $field( 'Single-line text input (also for numbers)', $text_like, [ 'aliases' => [ 'textfield', 'input', 'shorttext', 'singleline', 'number' ] ] ),
			'Email'             => $field( 'Email address input with validation', $text_like, [ 'aliases' => [ 'emailaddress' ] ] ),
			'Phone'             => $field(
				'Phone number input',
				$simple + [ 'mask' => self::text( 'Input mask, 9 stands for a digit, e.g. "+9 (999) 999-9999"' ) ],
				[ 'aliases' => [ 'telephone', 'tel', 'phonenumber', 'mobile' ] ]
			),
			'Paragraph'         => $field( 'Multi-line text area for longer answers', $simple, [ 'aliases' => [ 'textarea', 'message', 'longtext', 'multiline', 'comments' ] ] ),
			'Checkbox'          => $field( 'Checkboxes: pick one or more choices', $choice, [ 'aliases' => [ 'checkboxes', 'multiplechoice' ] ] ),
			'Radio'             => $field( 'Radio buttons: pick exactly one choice', $choice, [ 'aliases' => [ 'radiobutton', 'radiobuttons', 'radiogroup', 'singlechoice', 'rating' ] ] ),
			'Select'            => $field(
				'Dropdown list: pick one choice',
				$choice + [ 'placeholder' => self::text( 'Text shown before a choice is made' ) ],
				[ 'aliases' => [ 'dropdown', 'selectbox', 'picklist' ] ]
			),
			'Date'              => $field( 'Date picker', $text_like, [ 'aliases' => [ 'datepicker', 'birthday', 'dateofbirth' ] ] ),
			'Time'              => $field( 'Time picker', $text_like, [ 'aliases' => [ 'timepicker' ] ] ),
			'Confirm'           => $field(
				'Consent checkbox (agree to terms, privacy policy, photos, ...)',
				[
					'label'    => $label,
					'legal'    => self::text( 'Text shown above the checkbox (simple HTML allowed)', [ 'format' => 'html' ] ),
					'confirm'  => self::text( 'Text next to the checkbox' ),
					'hint'     => $hint,
					'required' => $required,
				],
				[ 'aliases' => [ 'consent', 'terms', 'agreement', 'gdpr', 'checkboxconsent' ] ]
			),
			'Submit'            => $field(
				'Submit button',
				[ 'label' => self::text( 'Button text' ) ],
				[
					'aliases' => [ 'button', 'submitbutton' ],
					'max'     => 1,
					'last'    => true,
				]
			),

			// Name.
			'FullName'          => $field( 'Full name in one input', $text_like, [ 'aliases' => [ 'name' ] ] ),
			'FirstName'         => $field( 'First (given) name', $text_like, [ 'aliases' => [ 'givenname' ] ] ),
			'LastName'          => $field( 'Last (family) name', $text_like, [ 'aliases' => [ 'surname', 'familyname' ] ] ),

			// Address.
			'Address1'          => $field( 'Street address, line 1', $text_like, [ 'aliases' => [ 'address', 'street', 'streetaddress', 'addressline1' ] ] ),
			'Address2'          => $field( 'Street address, line 2 (apartment, suite, ...)', $text_like, [ 'aliases' => [ 'addressline2' ] ] ),
			'City'              => $field( 'City', $text_like, [ 'aliases' => [ 'town' ] ] ),
			'State'             => $field( 'State, region or province', $text_like, [ 'aliases' => [ 'region', 'province', 'county' ] ] ),
			'Country'           => $field( 'Country dropdown', $text_like ),
			'PostCode'          => $field( 'Postal or ZIP code', $text_like, [ 'aliases' => [ 'zip', 'zipcode', 'postal', 'postalcode' ] ] ),

			// Uploads.
			'File'              => $field(
				'File upload; files are kept privately on this site',
				$simple + [
					'multiple'         => [
						'type'        => 'boolean',
						'description' => 'Whether several files may be uploaded',
					],
					'maxNumberOfFiles' => [
						'type'        => 'integer',
						'description' => 'Most files one person may upload (1-50)',
					],
					'allowedFileTypes' => [
						'type'        => 'array',
						'items'       => [
							'type' => 'string',
							'enum' => self::FILE_TYPES,
						],
						'description' => 'File types accepted; empty accepts every safe type',
					],
				],
				[
					'aliases' => [ 'upload', 'fileupload', 'attachment' ],
					'note'    => 'Never choose where files are stored; the owner does.',
				]
			),

			// Built-in messages.
			'SuccessMessage'    => $message( 'Message shown after a successful submission' ),
			'FailureMessage'    => $message( 'Message shown when a submission fails' ),
			'ProcessingMessage' => $message( 'Message shown while a submission is being sent' ),

			// Emails and redirect.
			'Notification'      => $action(
				'Email to the form owner for each new entry',
				[
					'to'      => self::text( 'The owner\'s email address (a real address, never a #tag)' ),
					'subject' => self::text( 'Email subject' ),
					'body'    => $body,
					'label'   => $name,
					'active'  => $active,
				],
				[ 'aliases' => [ 'email', 'emailnotification', 'notify', 'adminnotification' ] ]
			),
			'Autoresponder'     => $action(
				'Confirmation email to the person who filled in the form',
				[
					'to'      => self::text( 'The #tag of the form\'s Email field, e.g. "#email" (never a literal address)' ),
					'replyTo' => self::text( 'Reply-to email address (optional)' ),
					'subject' => self::text( 'Email subject' ),
					'body'    => $body,
					'label'   => $name,
					'active'  => $active,
				],
				[ 'aliases' => [ 'confirmationemail', 'autoreply', 'autoresponse' ] ]
			),
			'Redirect'          => $action(
				'Send the visitor to another page after a successful submission',
				[
					'url'    => self::text( 'Full http(s) address of the page', [ 'format' => 'uri' ] ),
					'label'  => $name,
					'active' => $active,
				],
				[ 'aliases' => [ 'redirecturl', 'thankyoupage' ] ]
			),

			// Spam protection.
			'Turnstile'         => $captcha( 'Cloudflare Turnstile spam check', [ 'cloudflare', 'cloudflareturnstile' ] ),
			'HCaptcha'          => $captcha( 'hCaptcha spam check', [] ),
			'ReCaptchaV3'       => $captcha( 'Google reCAPTCHA v3 spam check', [ 'recaptcha', 'captcha', 'googlerecaptcha' ] ),

			// Instant alerts.
			'Telegram'          => $alert( 'Telegram message for each new entry', 'a bot token and chat ID', [ 'telegramalert' ] ),
			'Slack'             => $alert( 'Slack message for each new entry', 'a Slack webhook address', [ 'slackalert' ] ),
			'Discord'           => $alert( 'Discord message for each new entry', 'a Discord webhook address', [ 'discordalert' ] ),
		];
	}

	/**
	 * Core's edit operations. Every index refers to the form as the CURRENT
	 * FORM listing shows it, before any operation of the same reply.
	 *
	 * @return array
	 */
	private static function core_operations(): array {
		$step     = [
			'type'        => 'integer',
			'description' => 'Step number (0-based)',
		];
		$index    = [
			'type'        => 'integer',
			'description' => 'Field number on that step (0-based)',
		];
		$action_i = [
			'type'        => 'integer',
			'description' => 'Action number (0-based)',
		];
		$props    = [
			'type'        => 'object',
			'x-target'    => 'field',
			'description' => 'Properties to change, from the component\'s list',
		];

		return [
			'add_field'         => [
				'description' => 'Add a field to a step',
				'params'      => [
					'step_index' => $step,
					'position'   => [
						'type'        => 'integer',
						'description' => 'Insert before this field number; leave out to add it before the Submit button',
					],
					'field'      => [
						'type'        => 'object',
						'x-component' => 'field',
						'description' => 'The new field: component plus properties',
					],
				],
				'required'    => [ 'field' ],
			],
			'update_field'      => [
				'description' => 'Change properties of a field',
				'params'      => [
					'step_index'  => $step,
					'field_index' => $index,
					'properties'  => $props,
				],
				'required'    => [ 'field_index', 'properties' ],
			],
			'remove_field'      => [
				'description' => 'Delete a field',
				'params'      => [
					'step_index'  => $step,
					'field_index' => $index,
				],
				'required'    => [ 'field_index' ],
			],
			'update_layout'     => [
				'description' => 'Arrange a step\'s fields in rows and columns (12-column grid)',
				'params'      => [
					'step_index' => $step,
					'rows'       => [
						'type'        => 'array',
						'description' => 'Every field of the step exactly once, row by row',
						'items'       => [
							'type'       => 'object',
							'properties' => [
								'fields' => [
									'type'        => 'array',
									'items'       => [ 'type' => 'integer' ],
									'description' => 'Field numbers on this row, left to right',
								],
								'widths' => [
									'type'        => 'array',
									'items'       => [ 'type' => 'integer' ],
									'description' => 'Column widths adding up to 12; leave out for equal widths',
								],
							],
							'required'   => [ 'fields' ],
						],
					],
				],
				'required'    => [ 'rows' ],
			],
			'update_form_title' => [
				'description' => 'Rename the form or change its description',
				'params'      => [
					'title'       => self::text( 'New title' ),
					'description' => self::text( 'New description' ),
				],
				'required'    => [],
			],
			'add_action'        => [
				'description' => 'Add an action (email, redirect, spam check, alert)',
				'params'      => [
					'field' => [
						'type'        => 'object',
						'x-component' => 'action',
						'description' => 'The new action: component plus properties',
					],
				],
				'required'    => [ 'field' ],
			],
			'update_action'     => [
				'description' => 'Change properties of an action',
				'params'      => [
					'field_index' => $action_i,
					'properties'  => [ 'x-target' => 'action' ] + $props,
				],
				'required'    => [ 'field_index', 'properties' ],
			],
			'remove_action'     => [
				'description' => 'Delete an action (not the three built-in messages)',
				'params'      => [ 'field_index' => $action_i ],
				'required'    => [ 'field_index' ],
			],
			'update_tracking'   => [
				'description' => 'Change how submissions are reported as conversions to Google Tag Manager, Google Analytics / Ads and Meta Pixel',
				'params'      => [
					'dataLayer' => [
						'type'        => 'boolean',
						'description' => 'Push an event to the Google Tag Manager dataLayer',
					],
					'gtag'      => [
						'type'        => 'boolean',
						'description' => 'Send a generate_lead event to Google Analytics 4 / Google Ads',
					],
					'metaPixel' => [
						'type'        => 'boolean',
						'description' => 'Send a Lead event to the Meta Pixel',
					],
					'event'     => self::text( 'dataLayer event name (letters, digits, - and _); empty for epicforms_submit' ),
				],
				'required'    => [],
			],
		];
	}
}
