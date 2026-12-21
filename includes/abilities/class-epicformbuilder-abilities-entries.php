<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-abilities-forms.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-exports.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-export.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-files.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-tag-values.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-action-log.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-spam-folder.php';
require_once __DIR__ . '/../handlers/class-epicformbuilder-handlers-rest-api-form-statistics.php';

/**
 * Execute callbacks of the entry, export and statistics abilities (see
 * Epicformbuilder_Abilities). They read through the dashboard's
 * repositories, services and handlers. Entries hold personal data: the
 * abilities only run for administrators, as the dashboard does.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Abilities_Entries {

	/**
	 * Export job statuses as agents see them.
	 */
	const EXPORT_STATUSES = [
		Epicformbuilder_Models_Export::STATUS_STARTED  => 'started',
		Epicformbuilder_Models_Export::STATUS_FAILED   => 'failed',
		Epicformbuilder_Models_Export::STATUS_FINISHED => 'finished',
	];

	/**
	 * Runs epicforms/list-submissions.
	 *
	 * @param array $input Input.
	 *
	 * @return array|WP_Error
	 */
	public static function list( $input = [] ) {
		$input  = is_array( $input ) ? $input : [];
		$form   = isset( $input['form_id'] ) && '' !== $input['form_id'] ? (string) $input['form_id'] : null;
		$folder = 'spam' === ( $input['folder'] ?? 'inbox' ) ? 'spam' : 'inbox';
		$start  = max( 0, (int) ( $input['start'] ?? 0 ) );
		$limit  = min( 100, max( 1, (int) ( $input['limit'] ?? 20 ) ) );

		try {
			$repository = self::repository();

			if ( 'spam' === $folder ) {
				$rows = $repository->spam( $form, $start, $limit );
			} elseif ( null !== $form ) {
				$rows = $repository->all( $form, $start, $limit );
			} else {
				$rows = $repository->get_recent( $start, $limit );
			}
		} catch ( Exception $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
		}

		return [
			'submissions' => array_values( array_map( static fn( $row ) => self::entry( $row['submission'], $row['form'], false ), $rows ) ),
			'folder'      => $folder,
			'start'       => $start,
			'limit'       => $limit,
		];
	}

	/**
	 * Runs epicforms/get-submission. Unlike opening the entry in the dashboard,
	 * it doesn't mark it as read.
	 *
	 * @param array $input Input.
	 *
	 * @return array|WP_Error
	 */
	public static function get( $input = [] ) {
		$found = self::find( (string) ( $input['submission_id'] ?? '' ) );

		if ( is_wp_error( $found ) ) {
			return $found;
		}

		return self::entry( $found['submission'], $found['form'], true );
	}

	/**
	 * Runs epicforms/mark-submission-read, which does what opening the entry in the
	 * dashboard does (the `epicforms_submission_view` action).
	 *
	 * @param array $input Input.
	 *
	 * @return array|WP_Error
	 */
	public static function mark_read( $input = [] ) {
		$found = self::find( (string) ( $input['submission_id'] ?? '' ) );

		if ( is_wp_error( $found ) ) {
			return $found;
		}

		$submission = $found['submission'];

		if ( null === $submission->viewed_utc ) {
			/** This action is documented in includes/handlers/class-epicformbuilder-handlers-rest-api-form-submission-get.php */
			do_action( 'epicforms_submission_view', $submission );

			$again      = self::find( $submission->uid );
			$submission = is_wp_error( $again ) ? $submission : $again['submission'];
		}

		return [
			'id'     => $submission->uid,
			'read'   => null !== $submission->viewed_utc,
			'readAt' => self::time( $submission->viewed_utc ),
		];
	}

	/**
	 * Runs epicforms/start-export: the dashboard's export, run to the end.
	 *
	 * @param array $input Input.
	 *
	 * @return array|WP_Error
	 */
	public static function start_export( $input = [] ) {
		$draft = Epicformbuilder_Abilities_Forms::draft( (string) ( $input['form_id'] ?? '' ) );

		if ( is_wp_error( $draft ) ) {
			return $draft;
		}

		$from = self::day( (string) ( $input['from'] ?? '' ) );
		$to   = self::day( (string) ( $input['to'] ?? '' ) );

		if ( null === $from || null === $to || $from > $to ) {
			return new WP_Error( 'epicforms_invalid_dates', __( 'Give the first and last day as YYYY-MM-DD, the first on or before the last.', 'epicforms' ), [ 'status' => 400 ] );
		}

		try {
			$export = Epicformbuilder_Services_Export::run( $draft->uid, $from, $to );
		} catch ( Exception $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
		}

		$empty = 0 === $export->items && Epicformbuilder_Models_Export::STATUS_FAILED !== $export->status;

		return [
			'id'           => $empty ? null : $export->uid,
			'formId'       => $export->form_uid,
			'status'       => $empty ? 'empty' : ( self::EXPORT_STATUSES[ $export->status ] ?? 'failed' ),
			'entries'      => (int) $export->items,
			'from'         => self::site_day( $export->from_utc ),
			'to'           => self::site_day( $export->to_utc ),
			'startedAt'    => self::time( $export->started_utc ),
			'finishedAt'   => self::time( $export->finished_utc ?? null ),
			'downloadPage' => self::export_page( $export->form_uid ),
		];
	}

	/**
	 * Runs epicforms/get-export.
	 *
	 * @param array $input Input.
	 *
	 * @return array|WP_Error
	 */
	public static function get_export( $input = [] ) {
		$row = ( new Epicformbuilder_Repositories_Exports() )->get( (string) ( $input['export_id'] ?? '' ) );

		if ( ! is_array( $row ) ) {
			return new WP_Error( 'epicforms_export_not_found', __( 'There is no export with that id.', 'epicforms' ), [ 'status' => 404 ] );
		}

		$status = (int) $row['status'];

		return [
			'id'           => (string) $row['uid'],
			'formId'       => (string) $row['form_uid'],
			'status'       => self::EXPORT_STATUSES[ $status ] ?? 'failed',
			'entries'      => (int) $row['items'],
			'from'         => self::site_day( new DateTime( (string) $row['from_utc'], new DateTimeZone( 'UTC' ) ) ),
			'to'           => self::site_day( new DateTime( (string) $row['to_utc'], new DateTimeZone( 'UTC' ) ) ),
			'startedAt'    => self::stored_time( $row['started_utc'] ?? null ),
			'finishedAt'   => self::stored_time( $row['finished_utc'] ?? null ),
			'downloadPage' => self::export_page( (string) $row['form_uid'] ),
		];
	}

	/**
	 * Runs epicforms/get-form-statistics: the form's Statistics page data.
	 *
	 * @param array $input Input.
	 *
	 * @return array|WP_Error
	 */
	public static function statistics( $input = [] ) {
		$draft = Epicformbuilder_Abilities_Forms::draft( (string) ( $input['form_id'] ?? '' ) );

		if ( is_wp_error( $draft ) ) {
			return $draft;
		}

		// Days on the site's clock, as the Statistics page counts them.
		$to   = isset( $input['to'] ) ? self::day( (string) $input['to'] ) : self::day( ( new DateTime( 'now', wp_timezone() ) )->format( 'Y-m-d' ) );
		$from = isset( $input['from'] ) ? self::day( (string) $input['from'] ) : ( null === $to ? null : ( clone $to )->modify( '-29 days' ) );

		if ( null === $from || null === $to || $from > $to ) {
			return new WP_Error( 'epicforms_invalid_dates', __( 'Give the first and last day as YYYY-MM-DD, the first on or before the last.', 'epicforms' ), [ 'status' => 400 ] );
		}

		if ( $from->diff( $to )->days > 366 ) {
			return new WP_Error( 'epicforms_invalid_dates', __( 'Ask for at most a year at a time.', 'epicforms' ), [ 'status' => 400 ] );
		}

		$request = new WP_REST_Request( 'GET' );
		$request->set_url_params( [ 'form' => $draft->uid ] );
		$request->set_param( 'start', $from->format( 'Y-m-d' ) );
		$request->set_param( 'end', $to->format( 'Y-m-d' ) );

		$data = Epicformbuilder_Abilities_Forms::data( Epicformbuilder_Handlers_REST_API_Form_Statistics::callback( $request ) );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$per_day = array_map( 'intval', (array) ( $data['submissions'] ?? [] ) );

		return [
			'formId'  => $draft->uid,
			'from'    => $from->format( 'Y-m-d' ),
			'to'      => $to->format( 'Y-m-d' ),
			'total'   => array_sum( $per_day ),
			'perDay'  => (object) $per_day,
			'choices' => array_values(
				array_map(
					static fn( $donut ) => [
						'label'   => (string) ( $donut['label'] ?? '' ),
						'options' => (object) array_map( 'intval', (array) ( $donut['options'] ?? [] ) ),
					],
					(array) ( $data['donuts'] ?? [] )
				)
			),
		];
	}

	// ---------------------------------------------------------------------
	// Helpers
	// ---------------------------------------------------------------------

	/**
	 * The submissions repository.
	 *
	 * @return Epicformbuilder_Repositories_Submissions
	 */
	private static function repository(): Epicformbuilder_Repositories_Submissions {
		return new Epicformbuilder_Repositories_Submissions( new Epicformbuilder_Factories_Form(), new Epicformbuilder_Factories_Submission() );
	}

	/**
	 * An entry with the form version it was made with, or a not-found error.
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return array{form: Epicformbuilder_Models_Form, submission: Epicformbuilder_Models_Submission}|WP_Error
	 */
	private static function find( string $uid ) {
		try {
			$found = self::repository()->get( $uid );
		} catch ( Exception $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
		}

		if ( ! $found['submission'] instanceof Epicformbuilder_Models_Submission || ! $found['form'] instanceof Epicformbuilder_Models_Form ) {
			return new WP_Error( 'epicforms_submission_not_found', __( 'There is no entry with that id.', 'epicforms' ), [ 'status' => 404 ] );
		}

		return $found;
	}

	/**
	 * An entry as the abilities return it: every answer as text, as the
	 * notification email shows it.
	 *
	 * @param Epicformbuilder_Models_Submission $submission Entry.
	 * @param Epicformbuilder_Models_Form       $form       The form version it was made with.
	 * @param bool                              $full       With files, email status and the entry page link.
	 *
	 * @return array
	 */
	private static function entry( $submission, $form, bool $full ): array {
		// A locked entry (epicforms_submission_locked) goes out without its answers.
		$stored     = $submission;
		$submission = Epicformbuilder_Services_Submission_Lock::guard( $submission );
		$values     = new Epicformbuilder_Services_Tag_Values();
		$answers = [];

		foreach ( self::fields_in_order( $form ) as $field ) {
			if ( in_array( $field->component, Epicformbuilder_Models_Form_Json_Field::LAYOUT_FIELDS, true ) ) {
				continue;
			}

			$data   = $values->field_data( $field, $submission );
			$answer = [
				'fieldId'   => (string) $field->id,
				'label'     => (string) $field->label,
				'component' => (string) $field->component,
				'tag'       => (string) $field->tag,
				'text'      => self::plain( $values->render_field( $data, $form ) ),
			];

			if ( $full && Epicformbuilder_Models_Form_Json_Field::TYPE_FILE === $field->component ) {
				$answer['files'] = array_map(
					static fn( array $item ) => [
						'name' => (string) $item['name'],
						'size' => (int) $item['size'],
						'type' => (string) $item['type'],
						'url'  => (string) $item['link'],
					],
					Epicformbuilder_Services_Files::with_links( $data['value'], (string) $submission->uid, (string) $field->id )
				);
			}

			$answers[] = $answer;
		}

		$spam = Epicformbuilder_Services_Spam_Folder::describe( $submission );

		$entry = [
			'id'        => (string) $submission->uid,
			'formId'    => (string) $submission->form_uid,
			'formTitle' => (string) $form->json->title,
			'createdAt' => (string) self::time( $submission->created_utc ),
			'read'      => null !== $submission->viewed_utc,
			'readAt'    => self::time( $submission->viewed_utc ),
			'spam'      => null === $spam ? null : [
				'reason' => (string) $spam['reason'],
				'at'     => gmdate( 'c', (int) $spam['utc'] ),
			],
			'answers'   => $answers,
			// Since 1.5.0: an add-on keeps this entry's answers back (epicforms_submission_locked).
			'locked'    => Epicformbuilder_Services_Submission_Lock::was_locked( $stored, $submission ),
		];

		if ( $full ) {
			$log = Epicformbuilder_Services_Action_Log::describe( $submission );

			$entry['emails']  = array_map(
				static fn( array $row ) => [
					'name'     => (string) $row['name'],
					'status'   => (string) $row['status'],
					'reason'   => (string) ( $row['reason'] ?? '' ),
					'attempts' => (int) $row['attempts'],
					'at'       => $row['utc'] > 0 ? gmdate( 'c', (int) $row['utc'] ) : null,
				],
				null === $log ? [] : $log['rows']
			);
			$entry['viewUrl'] = admin_url( 'admin.php?page=epicforms#/response/' . rawurlencode( (string) $submission->uid ) );
		}

		return $entry;
	}

	/**
	 * A form's fields in the order they show (step by step, row by row).
	 *
	 * @param Epicformbuilder_Models_Form $form Form.
	 *
	 * @return Epicformbuilder_Models_Form_Json_Field[]
	 */
	private static function fields_in_order( $form ): array {
		$fields = [];

		foreach ( $form->json->steps as $step ) {
			$by_id = [];

			foreach ( $step->fields as $field ) {
				$by_id[ $field->id ] = $field;
			}

			$layout = $step->layout;

			usort( $layout, static fn( $a, $b ) => [ $a->y, $a->x ] <=> [ $b->y, $b->x ] );

			foreach ( $layout as $item ) {
				if ( isset( $by_id[ $item->i ] ) ) {
					$fields[] = $by_id[ $item->i ];
					unset( $by_id[ $item->i ] );
				}
			}

			// A field the layout misses still has an answer to show.
			array_push( $fields, ...array_values( $by_id ) );
		}

		return $fields;
	}

	/**
	 * Rendered answer HTML as plain text.
	 *
	 * @param string $html Rendered answer.
	 *
	 * @return string
	 */
	private static function plain( string $html ): string {
		$html = (string) preg_replace( '#<br\s*/?>|</p>|</li>#i', "\n", $html );

		return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	/**
	 * A day as YYYY-MM-DD (UTC midnight), or null.
	 *
	 * @param string $value Date.
	 *
	 * @return DateTime|null
	 */
	private static function day( string $value ): ?DateTime {
		$day = DateTime::createFromFormat( '!Y-m-d', $value, new DateTimeZone( 'UTC' ) );

		return false !== $day && $day->format( 'Y-m-d' ) === $value ? $day : null;
	}

	/**
	 * The site's day (Settings > General time zone) a stored UTC moment of an
	 * export's range falls on: the days the export was asked for.
	 *
	 * @param DateTimeInterface $utc Moment.
	 *
	 * @return string `Y-m-d`.
	 */
	private static function site_day( DateTimeInterface $utc ): string {
		return wp_date( 'Y-m-d', $utc->getTimestamp() );
	}

	/**
	 * An ISO 8601 time, or null.
	 *
	 * @param DateTimeInterface|null $time Time.
	 *
	 * @return string|null
	 */
	private static function time( ?DateTimeInterface $time ): ?string {
		return null === $time ? null : gmdate( 'c', $time->getTimestamp() );
	}

	/**
	 * An ISO 8601 time from a stored UTC datetime column, or null.
	 *
	 * @param string|null $value Stored value.
	 *
	 * @return string|null
	 */
	private static function stored_time( ?string $value ): ?string {
		$time = null === $value || '' === $value ? false : strtotime( $value . ' UTC' );

		return false === $time ? null : gmdate( 'c', $time );
	}

	/**
	 * The form's Export page, where the administrator downloads exports.
	 *
	 * @param string $uid Form UID.
	 *
	 * @return string
	 */
	private static function export_page( string $uid ): string {
		return admin_url( 'admin.php?page=epicforms#/form/' . rawurlencode( $uid ) . '/export' );
	}
}
