<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-admin-controller.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-ai-catalog.php';
require_once __DIR__ . '/class-epicformbuilder-abilities-forms.php';
require_once __DIR__ . '/class-epicformbuilder-abilities-entries.php';

/**
 * Epic Forms abilities for the WordPress Abilities API, so AI agents
 * (through the MCP Adapter plugin, or the Abilities REST API) can manage
 * forms and read entries.
 *
 * Every ability uses the admin REST endpoints' permission check
 * (Epicformbuilder_REST_Admin_Controller::can_manage(): manage_options), and
 * its execute callback calls the same handlers, repositories and services
 * as the dashboard, so an agent can do nothing an administrator couldn't do
 * there. They only register when the Abilities API exists (WordPress 6.9+,
 * or its feature plugin).
 *
 * @since 1.2.0
 */
class Epicformbuilder_Abilities {

	/**
	 * Ability category slug.
	 */
	const CATEGORY = 'epicforms';

	/**
	 * Hooks registration in when the Abilities API is there.
	 *
	 * @param bool|null $available Whether the API exists (default: whether its functions do).
	 *
	 * @return bool Whether the abilities will register.
	 */
	public static function init( ?bool $available = null ): bool {
		$available = $available ?? self::api_exists();

		if ( ! $available ) {
			return false;
		}

		add_action( 'wp_abilities_api_categories_init', [ self::class, 'register_category' ] );
		add_action( 'wp_abilities_api_init', [ self::class, 'register' ] );

		return true;
	}

	/**
	 * Whether this WordPress has the Abilities API.
	 *
	 * @return bool
	 */
	public static function api_exists(): bool {
		return function_exists( 'wp_register_ability' ) && function_exists( 'wp_register_ability_category' );
	}

	/**
	 * Registers the Epic Forms ability category.
	 *
	 * @return void
	 */
	public static function register_category(): void {
		wp_register_ability_category(
			self::CATEGORY,
			[
				'label'       => __( 'Epic Forms', 'epicforms' ),
				'description' => __( 'Build and publish forms, read their entries and statistics, and export entries.', 'epicforms' ),
			]
		);
	}

	/**
	 * Registers every Epic Forms ability.
	 *
	 * @return void
	 */
	public static function register(): void {
		foreach ( self::definitions() as $name => $args ) {
			wp_register_ability( $name, $args );
		}
	}

	/**
	 * The permission check of every ability: the admin REST endpoints' own.
	 *
	 * @return bool
	 */
	public static function permission(): bool {
		return Epicformbuilder_REST_Admin_Controller::can_manage();
	}

	/**
	 * Every ability: name => wp_register_ability() arguments.
	 *
	 * @return array<string, array>
	 */
	public static function definitions(): array {
		$catalog  = Epicformbuilder_Services_AI_Catalog::get();
		$form_in  = self::form_input_schema( $catalog );
		$form_out = self::form_output_schema();

		$read  = self::meta( true, false, true );
		$write = self::meta( false, false, false );

		$personal = __( 'Entries hold the personal data people typed into the form; only administrators can read them, as in the dashboard.', 'epicforms' );

		$definitions = [
			'epicforms/list-forms'           => [
				'label'            => __( 'List forms', 'epicforms' ),
				'description'      => __( 'Lists the site’s forms, most recently changed first: id, title, whether it is published, and entries today, this week and this month.', 'epicforms' ),
				'input_schema'     => self::object(
					[
						'start' => self::integer( __( 'How many forms to skip (paging).', 'epicforms' ), 0, null, 0 ),
						'limit' => self::integer( __( 'How many forms to return.', 'epicforms' ), 1, 100, 20 ),
					]
				),
				'output_schema'    => self::object(
					[
						'forms' => [
							'type'  => 'array',
							'items' => self::form_summary_schema(),
						],
						'start' => [ 'type' => 'integer' ],
						'limit' => [ 'type' => 'integer' ],
					],
					[ 'forms' ]
				),
				'execute_callback' => [ Epicformbuilder_Abilities_Forms::class, 'list' ],
				'meta'             => $read,
			],
			'epicforms/get-form'             => [
				'label'            => __( 'Get a form', 'epicforms' ),
				'description'      => __( 'Returns a form as the editor has it now (its draft), in the shape update-form takes: steps with fields and rows, actions (emails, redirect, spam check, alerts), pinned components and conversion tracking. Only properties agents may change are shown; secrets such as captcha keys or alert tokens never are. Also says whether it is published and whether the draft has unpublished changes.', 'epicforms' ),
				'input_schema'     => self::object( [ 'form_id' => self::uid( __( 'The form’s id.', 'epicforms' ) ) ], [ 'form_id' ] ),
				'output_schema'    => $form_out,
				'execute_callback' => [ Epicformbuilder_Abilities_Forms::class, 'get' ],
				'meta'             => $read,
			],
			'epicforms/create-form'          => [
				'label'            => __( 'Create a form', 'epicforms' ),
				'description'      => __( 'Creates a new form (a draft, not yet on the site: publish it with publish-form). Give a title and the fields of each step; each field is a component with its properties. A Submit button is added at the end if missing, the built-in success, failure and processing messages are always there, and every new field and action starts with the editor’s defaults. Actions: Notification (email to the owner), Autoresponder (confirmation email to the person; "to" is the #tag of an Email field), Redirect, spam checks and alerts. Rows place fields side by side (field ids are only known after creation, so leave rows out here). Returns the form as get-form does, with any warnings about what was adjusted.', 'epicforms' ),
				'input_schema'     => self::object( $form_in, [ 'title', 'steps' ] ),
				'output_schema'    => $form_out,
				'execute_callback' => [ Epicformbuilder_Abilities_Forms::class, 'create' ],
				'meta'             => self::meta( false, false, false ),
			],
			'epicforms/update-form'          => [
				'label'            => __( 'Update a form', 'epicforms' ),
				'description'      => __( 'Changes a form’s draft, as saving in the editor does (publish-form puts it on the site). Read it with get-form first and send back what changes: each top-level key sent (title, description, steps, actions, pinned, tracking) replaces that part, keys left out stay as they are. A component with the id of one on the form keeps everything not sent (including settings agents can’t see, such as keys and tokens) and gets the properties sent; one without an id is new; one left out of a list sent is removed (except the three built-in messages). To move fields or put them side by side, send each step’s rows: field ids left to right and widths adding up to 12. Returns the form as get-form does, with any warnings.', 'epicforms' ),
				'input_schema'     => self::object( [ 'form_id' => self::uid( __( 'The form’s id.', 'epicforms' ) ) ] + $form_in, [ 'form_id' ] ),
				'output_schema'    => $form_out,
				'execute_callback' => [ Epicformbuilder_Abilities_Forms::class, 'update' ],
				'meta'             => self::meta( false, true, false ),
			],
			'epicforms/publish-form'         => [
				'label'            => __( 'Publish a form', 'epicforms' ),
				'description'      => __( 'Publishes a form’s draft, as the editor’s Publish button does: visitors see this version from now on, and entries keep the version they were made with. Refused, with the reasons, while the form has problems the editor would block Publish for (for example a spam check without its keys or a redirect without an address). Embed a form with its shortcode or the Epic Forms block.', 'epicforms' ),
				'input_schema'     => self::object( [ 'form_id' => self::uid( __( 'The form’s id.', 'epicforms' ) ) ], [ 'form_id' ] ),
				'output_schema'    => self::object(
					[
						'id'          => [ 'type' => 'string' ],
						'revision'    => [ 'type' => 'integer' ],
						'publishedAt' => self::nullable( 'string' ),
						'shortcode'   => [ 'type' => 'string' ],
						'editUrl'     => [ 'type' => 'string' ],
					],
					[ 'id', 'revision' ]
				),
				'execute_callback' => [ Epicformbuilder_Abilities_Forms::class, 'publish' ],
				'meta'             => $write,
			],
			'epicforms/list-submissions'     => [
				'label'            => __( 'List entries', 'epicforms' ),
				'description'      => __( 'Lists form entries (submissions), newest first, with each answer as text: of one form or of every form, from the inbox or the spam folder. Reading them doesn’t mark them as read.', 'epicforms' ) . ' ' . $personal,
				'input_schema'     => self::object(
					[
						'form_id' => self::uid( __( 'Only this form’s entries (leave out for every form).', 'epicforms' ) ),
						'folder'  => [
							'type'        => 'string',
							'enum'        => [ 'inbox', 'spam' ],
							'default'     => 'inbox',
							'description' => __( 'inbox (default) or spam (suspected spam the site kept aside).', 'epicforms' ),
						],
						'start'   => self::integer( __( 'How many entries to skip (paging).', 'epicforms' ), 0, null, 0 ),
						'limit'   => self::integer( __( 'How many entries to return.', 'epicforms' ), 1, 100, 20 ),
					]
				),
				'output_schema'    => self::object(
					[
						'submissions' => [
							'type'  => 'array',
							'items' => self::submission_schema(),
						],
						'folder'      => [ 'type' => 'string' ],
						'start'       => [ 'type' => 'integer' ],
						'limit'       => [ 'type' => 'integer' ],
					],
					[ 'submissions' ]
				),
				'execute_callback' => [ Epicformbuilder_Abilities_Entries::class, 'list' ],
				'meta'             => $read,
			],
			'epicforms/get-submission'       => [
				'label'            => __( 'Get an entry', 'epicforms' ),
				'description'      => __( 'Returns one entry: every answer as text (uploaded files with administrators’ download links), whether it was read, whether it is in the spam folder and why, and what happened to each email and alert. Doesn’t mark it as read (use mark-submission-read).', 'epicforms' ) . ' ' . $personal,
				'input_schema'     => self::object( [ 'submission_id' => self::uid( __( 'The entry’s id.', 'epicforms' ) ) ], [ 'submission_id' ] ),
				'output_schema'    => self::submission_schema( true ),
				'execute_callback' => [ Epicformbuilder_Abilities_Entries::class, 'get' ],
				'meta'             => $read,
			],
			'epicforms/mark-submission-read' => [
				'label'            => __( 'Mark an entry as read', 'epicforms' ),
				'description'      => __( 'Marks an entry as read, as opening it in the dashboard does.', 'epicforms' ),
				'input_schema'     => self::object( [ 'submission_id' => self::uid( __( 'The entry’s id.', 'epicforms' ) ) ], [ 'submission_id' ] ),
				'output_schema'    => self::object(
					[
						'id'     => [ 'type' => 'string' ],
						'read'   => [ 'type' => 'boolean' ],
						'readAt' => self::nullable( 'string' ),
					],
					[ 'id', 'read' ]
				),
				'execute_callback' => [ Epicformbuilder_Abilities_Entries::class, 'mark_read' ],
				'meta'             => self::meta( false, false, true ),
			],
			'epicforms/start-export'         => [
				'label'            => __( 'Export entries to CSV', 'epicforms' ),
				'description'      => __( 'Exports a form’s inbox entries between two dates (inclusive, days in the site’s time zone) to a CSV file, as the dashboard’s Export does, and waits until it is ready. The file stays private on the site: the administrator downloads it from the form’s Export page (downloadPage). With no entries in the range, nothing is kept and status is "empty".', 'epicforms' ) . ' ' . $personal,
				'input_schema'     => self::object(
					[
						'form_id' => self::uid( __( 'The form’s id.', 'epicforms' ) ),
						'from'    => self::date( __( 'First day, YYYY-MM-DD, in the site’s time zone.', 'epicforms' ) ),
						'to'      => self::date( __( 'Last day, YYYY-MM-DD, in the site’s time zone.', 'epicforms' ) ),
					],
					[ 'form_id', 'from', 'to' ]
				),
				'output_schema'    => self::export_schema(),
				'execute_callback' => [ Epicformbuilder_Abilities_Entries::class, 'start_export' ],
				'meta'             => $write,
			],
			'epicforms/get-export'           => [
				'label'            => __( 'Get an export', 'epicforms' ),
				'description'      => __( 'Returns a CSV export’s status (finished or failed), how many entries it holds, and where the administrator downloads it.', 'epicforms' ),
				'input_schema'     => self::object( [ 'export_id' => self::uid( __( 'The export’s id (from start-export).', 'epicforms' ) ) ], [ 'export_id' ] ),
				'output_schema'    => self::export_schema(),
				'execute_callback' => [ Epicformbuilder_Abilities_Entries::class, 'get_export' ],
				'meta'             => $read,
			],
			'epicforms/get-form-statistics'  => [
				'label'            => __( 'Get form statistics', 'epicforms' ),
				'description'      => __( 'Returns a form’s statistics for a period (default: the last 30 days), as its Statistics page shows them, in days of the site’s time zone: entries per day and in total, and how often each choice of its choice fields was picked.', 'epicforms' ),
				'input_schema'     => self::object(
					[
						'form_id' => self::uid( __( 'The form’s id.', 'epicforms' ) ),
						'from'    => self::date( __( 'First day, YYYY-MM-DD, in the site’s time zone; default 29 days before "to".', 'epicforms' ) ),
						'to'      => self::date( __( 'Last day, YYYY-MM-DD, in the site’s time zone; default today.', 'epicforms' ) ),
					],
					[ 'form_id' ]
				),
				'output_schema'    => self::object(
					[
						'formId'  => [ 'type' => 'string' ],
						'from'    => [ 'type' => 'string' ],
						'to'      => [ 'type' => 'string' ],
						'total'   => [ 'type' => 'integer' ],
						'perDay'  => [
							'type'        => 'object',
							'description' => 'YYYY-MM-DD => entries',
						],
						'choices' => [
							'type'  => 'array',
							'items' => self::object(
								[
									'label'   => [ 'type' => 'string' ],
									'options' => [
										'type'        => 'object',
										'description' => 'choice => times picked (other_option: an answer typed into "Other")',
									],
								]
							),
						],
					],
					[ 'formId', 'total', 'perDay', 'choices' ]
				),
				'execute_callback' => [ Epicformbuilder_Abilities_Entries::class, 'statistics' ],
				'meta'             => $read,
			],
		];

		foreach ( $definitions as $name => $args ) {
			$definitions[ $name ]['execute_callback'] = self::for_known_owner( $args['execute_callback'] );
			$definitions[ $name ]                    += [
				'category'            => self::CATEGORY,
				'permission_callback' => [ self::class, 'permission' ],
			];
		}

		return $definitions;
	}

	/**
	 * Wraps an ability's work so that it refuses, before touching any form or
	 * entry, when the owner is unknown (since 1.6.0).
	 *
	 * @param callable $execute The ability's execute callback.
	 *
	 * @return Closure
	 */
	private static function for_known_owner( callable $execute ): Closure {
		return static function ( $input = [] ) use ( $execute ) {
			if ( ! Epicformbuilder_Owner::known() ) {
				return Epicformbuilder_Owner_REST::error();
			}

			return $execute( $input );
		};
	}

	// ---------------------------------------------------------------------
	// Schemas
	// ---------------------------------------------------------------------

	/**
	 * Ability meta: annotations, and shown to clients (REST and MCP).
	 *
	 * @param bool $read_only   Changes nothing.
	 * @param bool $destructive May remove or overwrite something.
	 * @param bool $idempotent  Repeating it changes nothing more.
	 *
	 * @return array
	 */
	private static function meta( bool $read_only, bool $destructive, bool $idempotent ): array {
		return [
			'annotations'  => [
				'readonly'      => $read_only,
				'destructive'   => $destructive,
				'idempotent'    => $idempotent,
				'openWorldHint' => false,
			],
			// Clients such as the REST API and the MCP Adapter; WordPress 6.9
			// and 7.0 read only `show_in_rest` for the REST API.
			'public'       => true,
			'show_in_rest' => true,
			'mcp'          => [
				'public' => true,
				'type'   => 'tool',
			],
		];
	}

	/**
	 * An object schema.
	 *
	 * @param array    $properties Properties.
	 * @param string[] $required   Required properties.
	 *
	 * @return array
	 */
	private static function object( array $properties, array $required = [] ): array {
		$schema = [
			'type'       => 'object',
			'properties' => $properties,
		];

		if ( [] !== $required ) {
			$schema['required'] = $required;
		} else {
			$schema['default'] = [];
		}

		return $schema;
	}

	/**
	 * An integer schema.
	 *
	 * @param string   $description What it is.
	 * @param int|null $min         Minimum.
	 * @param int|null $max         Maximum.
	 * @param int|null $fallback    Default.
	 *
	 * @return array
	 */
	private static function integer( string $description, ?int $min = null, ?int $max = null, ?int $fallback = null ): array {
		return array_filter(
			[
				'type'        => 'integer',
				'description' => $description,
				'minimum'     => $min,
				'maximum'     => $max,
				'default'     => $fallback,
			],
			static fn( $v ) => null !== $v
		);
	}

	/**
	 * A UUID schema (form, entry and export ids).
	 *
	 * @param string $description What it is.
	 *
	 * @return array
	 */
	private static function uid( string $description ): array {
		return [
			'type'        => 'string',
			'format'      => 'uuid',
			'description' => $description,
		];
	}

	/**
	 * A YYYY-MM-DD date schema.
	 *
	 * @param string $description What it is.
	 *
	 * @return array
	 */
	private static function date( string $description ): array {
		return [
			'type'        => 'string',
			'pattern'     => '^\d{4}-\d{2}-\d{2}$',
			'description' => $description,
		];
	}

	/**
	 * A type or null.
	 *
	 * @param string $type JSON type.
	 *
	 * @return array
	 */
	private static function nullable( string $type ): array {
		return [ 'type' => [ $type, 'null' ] ];
	}

	/**
	 * The parts of a form agents send (create-form, update-form), from the
	 * AI catalog: each kind of component lists the components of that kind
	 * and their properties, as the form JSON names them.
	 *
	 * @param array $catalog Catalog.
	 *
	 * @return array Properties schema.
	 */
	public static function form_input_schema( array $catalog ): array {
		$schema = [
			'title'       => [
				'type'        => 'string',
				'maxLength'   => 200,
				'description' => __( 'Form title.', 'epicforms' ),
			],
			'description' => [
				'type'        => 'string',
				'maxLength'   => 1000,
				'description' => __( 'Form description (for the site owner).', 'epicforms' ),
			],
			'steps'       => [
				'type'        => 'array',
				'minItems'    => 1,
				'maxItems'    => Epicformbuilder_Services_Agent_Forms::MAX_STEPS,
				'description' => __( 'The form’s steps; most forms have one. Several steps need a multi-step component in pinned, when this site has one.', 'epicforms' ),
				'items'       => [
					'type'       => 'object',
					'properties' => [
						'title'       => [ 'type' => 'string' ],
						'description' => [ 'type' => 'string' ],
						'fields'      => [
							'type'        => 'array',
							'maxItems'    => Epicformbuilder_Services_AI_Reply::MAX_FIELDS,
							'description' => __( 'The step’s fields, top to bottom.', 'epicforms' ),
							'items'       => self::components_schema( $catalog, 'field' ),
						],
						'rows'        => [
							'type'        => 'array',
							'description' => __( 'Optional: how the step’s fields sit in the 12-column grid, row by row. Fields left out get a row each at the end.', 'epicforms' ),
							'items'       => [
								'type'       => 'object',
								'properties' => [
									'fields' => [
										'type'        => 'array',
										'items'       => [ 'type' => 'string' ],
										'minItems'    => 1,
										'maxItems'    => Epicformbuilder_Services_Agent_Forms::GRID_COLUMNS,
										'description' => __( 'Field ids, left to right.', 'epicforms' ),
									],
									'widths' => [
										'type'        => 'array',
										'items'       => [
											'type'    => 'integer',
											'minimum' => 1,
											'maximum' => Epicformbuilder_Services_Agent_Forms::GRID_COLUMNS,
										],
										'description' => __( 'Column widths adding up to 12; leave out for equal widths.', 'epicforms' ),
									],
								],
								'required'   => [ 'fields' ],
							],
						],
					],
					'required'   => [ 'fields' ],
				],
			],
			'actions'     => [
				'type'        => 'array',
				'description' => __( 'What happens with each entry: emails, a redirect, a spam check, alerts, and the three built-in messages.', 'epicforms' ),
				'items'       => self::components_schema( $catalog, 'action' ),
			],
			'tracking'    => [
				'type'        => 'object',
				'description' => __( 'How entries are reported as conversions.', 'epicforms' ),
				'properties'  => [
					'dataLayer' => [
						'type'        => 'boolean',
						'description' => __( 'Push an event to the Google Tag Manager dataLayer.', 'epicforms' ),
					],
					'gtag'      => [
						'type'        => 'boolean',
						'description' => __( 'Send a generate_lead event to Google Analytics 4 / Google Ads.', 'epicforms' ),
					],
					'metaPixel' => [
						'type'        => 'boolean',
						'description' => __( 'Send a Lead event to the Meta Pixel.', 'epicforms' ),
					],
					'event'     => [
						'type'        => 'string',
						'pattern'     => '^([A-Za-z0-9_-]{1,40})?$',
						'description' => __( 'dataLayer event name; empty for epicforms_submit.', 'epicforms' ),
					],
				],
			],
		];

		if ( [] !== Epicformbuilder_Services_AI_Catalog::of_kind( $catalog, 'pinned' ) ) {
			$schema['pinned'] = [
				'type'        => 'array',
				'description' => __( 'Form-level components outside the steps, such as multi-step navigation.', 'epicforms' ),
				'items'       => self::components_schema( $catalog, 'pinned' ),
			];
		}

		return $schema;
	}

	/**
	 * One component of a kind: one schema per catalog component.
	 *
	 * @param array  $catalog Catalog.
	 * @param string $kind    `field`, `action` or `pinned`.
	 *
	 * @return array
	 */
	private static function components_schema( array $catalog, string $kind ): array {
		$options = [];

		foreach ( Epicformbuilder_Services_AI_Catalog::of_kind( $catalog, $kind ) as $name => $entry ) {
			$description = $entry['description'];

			if ( '' !== $entry['note'] ) {
				$description .= '. ' . $entry['note'];
			}

			if ( ! $entry['addable'] ) {
				$description .= '. ' . __( 'Built in: it can be changed, not added.', 'epicforms' );
			} elseif ( $entry['max'] > 0 ) {
				/* translators: %d: number. */
				$description .= '. ' . sprintf( __( 'At most %d per form.', 'epicforms' ), $entry['max'] );
			}

			$props = [];

			foreach ( $entry['props'] as $prop => $prop_schema ) {
				$props[ $prop ] = self::json_schema( $prop_schema );
			}

			$options[] = [
				'type'        => 'object',
				'title'       => $name,
				'description' => $description,
				'properties'  => [
					'id'        => [
						'type'        => 'string',
						'description' => __( 'Id of a component already on the form (from get-form); leave out for a new one.', 'epicforms' ),
					],
					'component' => [
						'type' => 'string',
						'enum' => [ $name ],
					],
				] + $props,
				'required'    => [ 'component' ],
			];
		}

		return [ 'oneOf' => $options ];
	}

	/**
	 * A catalog property schema as plain JSON schema (no catalog-only keys).
	 *
	 * @param array $schema Catalog property schema.
	 *
	 * @return array
	 */
	private static function json_schema( array $schema ): array {
		unset( $schema['x-component'], $schema['x-target'] );

		if ( 'html' === ( $schema['format'] ?? '' ) ) {
			unset( $schema['format'] );
		}

		foreach ( [ 'items' ] as $key ) {
			if ( isset( $schema[ $key ] ) && is_array( $schema[ $key ] ) ) {
				$schema[ $key ] = self::json_schema( $schema[ $key ] );
			}
		}

		if ( isset( $schema['properties'] ) && is_array( $schema['properties'] ) ) {
			$schema['properties'] = array_map( [ self::class, 'json_schema' ], $schema['properties'] );
		}

		return $schema;
	}

	/**
	 * A form as get-form, create-form and update-form return it.
	 *
	 * @return array
	 */
	private static function form_output_schema(): array {
		$components = [
			'type'  => 'array',
			'items' => self::object(
				[
					'id'        => [ 'type' => 'string' ],
					'component' => [ 'type' => 'string' ],
				],
				[ 'id', 'component' ]
			),
		];

		return self::object(
			[
				'id'                    => [ 'type' => 'string' ],
				'title'                 => [ 'type' => 'string' ],
				'description'           => [ 'type' => 'string' ],
				'steps'                 => [
					'type'  => 'array',
					'items' => self::object(
						[
							'title'       => [ 'type' => 'string' ],
							'description' => [ 'type' => 'string' ],
							'fields'      => $components,
							'rows'        => [
								'type'  => 'array',
								'items' => self::object(
									[
										'fields' => [
											'type'  => 'array',
											'items' => [ 'type' => 'string' ],
										],
										'widths' => [
											'type'  => 'array',
											'items' => [ 'type' => 'integer' ],
										],
									]
								),
							],
						]
					),
				],
				'actions'               => $components,
				'pinned'                => $components,
				'tracking'              => [ 'type' => 'object' ],
				'logicRules'            => [
					'type'        => 'integer',
					'description' => 'Conditional logic rules on the form (set in the editor).',
				],
				'published'             => [ 'type' => 'boolean' ],
				'revision'              => self::nullable( 'integer' ),
				'publishedAt'           => self::nullable( 'string' ),
				'hasUnpublishedChanges' => [ 'type' => 'boolean' ],
				'shortcode'             => [ 'type' => 'string' ],
				'editUrl'               => [ 'type' => 'string' ],
				'warnings'              => [
					'type'  => 'array',
					'items' => [ 'type' => 'string' ],
				],
			],
			[ 'id', 'title', 'steps', 'actions', 'published' ]
		);
	}

	/**
	 * A form in list-forms.
	 *
	 * @return array
	 */
	private static function form_summary_schema(): array {
		return self::object(
			[
				'id'          => [ 'type' => 'string' ],
				'title'       => [ 'type' => 'string' ],
				'description' => [ 'type' => 'string' ],
				'published'   => [ 'type' => 'boolean' ],
				'publishedAt' => self::nullable( 'string' ),
				'entries'     => self::object(
					[
						'today' => [ 'type' => 'integer' ],
						'week'  => [ 'type' => 'integer' ],
						'month' => [ 'type' => 'integer' ],
					]
				),
				'editUrl'     => [ 'type' => 'string' ],
			],
			[ 'id', 'title', 'published' ]
		);
	}

	/**
	 * An entry in list-submissions and get-submission.
	 *
	 * @param bool $full With get-submission's extra details.
	 *
	 * @return array
	 */
	private static function submission_schema( bool $full = false ): array {
		$answer = [
			'fieldId'   => [ 'type' => 'string' ],
			'label'     => [ 'type' => 'string' ],
			'component' => [ 'type' => 'string' ],
			'tag'       => [ 'type' => 'string' ],
			'text'      => [ 'type' => 'string' ],
		];

		if ( $full ) {
			$answer['files'] = [
				'type'  => 'array',
				'items' => self::object(
					[
						'name' => [ 'type' => 'string' ],
						'size' => [ 'type' => 'integer' ],
						'type' => [ 'type' => 'string' ],
						'url'  => [ 'type' => 'string' ],
					]
				),
			];
		}

		$properties = [
			'id'        => [ 'type' => 'string' ],
			'formId'    => [ 'type' => 'string' ],
			'formTitle' => [ 'type' => 'string' ],
			'createdAt' => [ 'type' => 'string' ],
			'read'      => [ 'type' => 'boolean' ],
			'readAt'    => self::nullable( 'string' ),
			'spam'      => [
				'type'       => [ 'object', 'null' ],
				'properties' => [
					'reason' => [ 'type' => 'string' ],
					'at'     => [ 'type' => 'string' ],
				],
			],
			'answers'   => [
				'type'  => 'array',
				'items' => self::object( $answer ),
			],
		];

		if ( $full ) {
			$properties['emails']  = [
				'type'        => 'array',
				'description' => 'What happened to each email and alert of the entry.',
				'items'       => self::object(
					[
						'name'     => [ 'type' => 'string' ],
						'status'   => [ 'type' => 'string' ],
						'reason'   => [ 'type' => 'string' ],
						'attempts' => [ 'type' => 'integer' ],
						'at'       => self::nullable( 'string' ),
					]
				),
			];
			$properties['viewUrl'] = [ 'type' => 'string' ];
		}

		return self::object( $properties, [ 'id', 'formId', 'createdAt', 'read', 'answers' ] );
	}

	/**
	 * A CSV export in start-export and get-export.
	 *
	 * @return array
	 */
	private static function export_schema(): array {
		return self::object(
			[
				'id'           => self::nullable( 'string' ),
				'formId'       => [ 'type' => 'string' ],
				'status'       => [
					'type' => 'string',
					'enum' => [ 'finished', 'failed', 'started', 'empty' ],
				],
				'entries'      => [ 'type' => 'integer' ],
				'from'         => [ 'type' => 'string' ],
				'to'           => [ 'type' => 'string' ],
				'startedAt'    => self::nullable( 'string' ),
				'finishedAt'   => self::nullable( 'string' ),
				'downloadPage' => [ 'type' => 'string' ],
			],
			[ 'formId', 'status', 'entries' ]
		);
	}
}
