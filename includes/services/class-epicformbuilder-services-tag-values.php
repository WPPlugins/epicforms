<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-services-files.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-submission-traits.php';

/**
 * Renders a single field's (or the built-in `submission` tag's) value for an
 * email tag mention.
 *
 * Split out of Epicformbuilder_Services_Tags so the DOM-walking/placeholder
 * mechanics in that class stay short; this class only decides *what string*
 * a resolved mention becomes.
 *
 * Free-core field types (Text, Email, Phone, Paragraph, the name/address
 * fields, Checkbox/Select/Radio, Consent, Date/Time, FreeText) are rendered
 * directly, mirroring what the paid `epicforms-notification` add-on's
 * `Epicformbuilder_Services_Tags_Premium::regular()` already does for those
 * same types (a free site never has that class loaded, so this cannot call
 * it - the logic is intentionally kept in step with it by hand instead).
 * Anything else - a field type only an add-on defines, e.g. a payment,
 * upload or signature field - goes through the `epicforms_email_tag_value`
 * filter so a paid add-on can render it (file links, payment status, ...),
 * with a safe generic fallback when no add-on is active.
 *
 * @package Epicformbuilder\Services
 */
class Epicformbuilder_Services_Tag_Values {

	use Epicformbuilder_Submission_Extractors_Trait;

	/**
	 * Component types this class knows how to render itself, without going
	 * through the `epicforms_email_tag_value` filter.
	 *
	 * `Hidden` is included even though the brief that shaped this class did
	 * not name it: it is a core field type (not an add-on one), so treating
	 * it as "unknown" would be wrong even though, in practice, both paths
	 * currently produce the same escaped-scalar output.
	 *
	 * @var string[]
	 */
	private const CORE_COMPONENTS = [
		Epicformbuilder_Models_Form_Json_Field::TYPE_TEXT,
		Epicformbuilder_Models_Form_Json_Field::TYPE_EMAIL,
		Epicformbuilder_Models_Form_Json_Field::TYPE_PHONE,
		Epicformbuilder_Models_Form_Json_Field::TYPE_PARAGRAPH,
		Epicformbuilder_Models_Form_Json_Field::TYPE_FULL_NAME,
		Epicformbuilder_Models_Form_Json_Field::TYPE_FIRST_NAME,
		Epicformbuilder_Models_Form_Json_Field::TYPE_LAST_NAME,
		Epicformbuilder_Models_Form_Json_Field::TYPE_ADDRESS_1,
		Epicformbuilder_Models_Form_Json_Field::TYPE_ADDRESS_2,
		Epicformbuilder_Models_Form_Json_Field::TYPE_CITY,
		Epicformbuilder_Models_Form_Json_Field::TYPE_STATE,
		Epicformbuilder_Models_Form_Json_Field::TYPE_COUNTRY,
		Epicformbuilder_Models_Form_Json_Field::TYPE_POST_CODE,
		Epicformbuilder_Models_Form_Json_Field::TYPE_CHECKBOX,
		Epicformbuilder_Models_Form_Json_Field::TYPE_SELECT,
		Epicformbuilder_Models_Form_Json_Field::TYPE_RADIO,
		Epicformbuilder_Models_Form_Json_Field::TYPE_CONSENT,
		Epicformbuilder_Models_Form_Json_Field::TYPE_DATE,
		Epicformbuilder_Models_Form_Json_Field::TYPE_TIME,
		Epicformbuilder_Models_Form_Json_Field::TYPE_FREE_TEXT,
		Epicformbuilder_Models_Form_Json_Field::TYPE_HIDDEN,
		Epicformbuilder_Models_Form_Json_Field::TYPE_FILE,
	];

	/**
	 * Date-picker format tag => PHP `date()` format, kept in step with
	 * `Epicformbuilder_Services_Tags_Premium::regular()`.
	 *
	 * @var array<string, string>
	 */
	private const DATE_FORMATS = [
		'MM/dd/yyyy'   => 'm/d/Y',
		'dd/MM/yyyy'   => 'd/m/Y',
		'yyyy/MM/dd'   => 'Y/m/d',
		'MMMM d, yyyy' => 'F j, Y',
		'M/d/yyyy'     => 'n/j/Y',
		'd/M/yyyy'     => 'j/n/Y',
		'yyyy/M/d'     => 'Y/n/j',
		'd MMMM, yyyy' => 'j F, Y',
		'yyyy, MMMM d' => 'Y, F j',
		'MMM d, yyyy'  => 'M j, Y',
		'd MMM, yyyy'  => 'j M, Y',
		'yyyy, MMM d'  => 'Y, M j',
	];

	/**
	 * Time-picker format tag => PHP `date()` format, kept in step with
	 * `Epicformbuilder_Services_Tags_Premium::regular()`.
	 *
	 * @var array<string, string>
	 */
	private const TIME_FORMATS = [
		'h:mm aa'   => 'g:i a',
		'h:mm aaaa' => 'g:i A',
		'HH:mm'     => 'H:i',
	];

	/**
	 * Builds the plain-array shape every renderer below (and the
	 * `epicforms_email_tag_value` filter) works with, for every field the
	 * form defines - keyed by the field's tag.
	 *
	 * Fields with no tag configured cannot be mentioned, so they are left
	 * out of the map (an empty-string key would be ambiguous anyway).
	 *
	 * @param Epicformbuilder_Models_Submission $submission Submission the values come from.
	 * @param Epicformbuilder_Models_Form       $form Form the fields are defined on.
	 * @return array<string, array>
	 */
	public function fields_by_tag( Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ): array {
		$by_tag = [];

		foreach ( $form->json->steps as $step ) {
			foreach ( $step->fields as $field ) {
				if ( '' === $field->tag ) {
					continue;
				}

				$by_tag[ $field->tag ] = $this->field_data( $field, $submission );
			}
		}

		return $by_tag;
	}

	/**
	 * Renders the value of one mentioned field.
	 *
	 * @param array                       $field Field data, as built by field_data().
	 * @param Epicformbuilder_Models_Form $form Form the field belongs to (passed through to the filter).
	 * @return string HTML-safe string. Empty when the field carries no submitted value.
	 */
	public function render_field( array $field, Epicformbuilder_Models_Form $form ): string {
		$value = $field['value'];

		if ( $this->is_blank( $value ) ) {
			return '';
		}

		if ( in_array( $field['component'], self::CORE_COMPONENTS, true ) ) {
			return $this->render_core_value( $field, $value );
		}

		$default = esc_html( $this->format_value( $value ) );

		/**
		 * Filters the rendered value of a non-core (add-on) component's email tag mention.
		 *
		 * Core only knows how to render its own field types (see
		 * Epicformbuilder_Services_Tag_Values::CORE_COMPONENTS). A field type
		 * only an add-on defines - a payment, an uploaded file, a signature,
		 * ... - reaches this filter instead, so the add-on can render it (a
		 * download link, a payment status, an inline signature image); with
		 * no add-on active, `$rendered_default` is a safe, escaped, generic
		 * rendering of whatever was submitted.
		 *
		 * The returned string is spliced into the email's HTML as-is, not
		 * escaped again afterwards - the same contract the add-on's own
		 * `epicforms_tags_apply_to_email_message` filter has always had. A
		 * filter that wants markup (a link, an <img>) returns it directly;
		 * one that renders any part of `$value` (or other submitter-controlled
		 * data) as plain text must escape it itself (e.g. `esc_html()`,
		 * `esc_url()`), or it reopens the HTML-injection hole this change
		 * closed for core's own field types.
		 *
		 * @since 1.1.0
		 *
		 * @param string                       $rendered_default Escaped generic rendering of $value.
		 * @param array                        $field The field, as built by Epicformbuilder_Services_Tag_Values::field_data() (id, component, label, tag, required, value, and, where relevant, options/format/currency/showRich).
		 * @param mixed                        $value The field's raw submitted value.
		 * @param Epicformbuilder_Models_Form  $form The form the field belongs to.
		 * @return string HTML, inserted into the email body unescaped - callers must escape/sanitize any dynamic content themselves.
		 */
		return apply_filters( 'epicforms_email_tag_value', $default, $field, $value, $form );
	}

	/**
	 * Renders the built-in `submission` tag: every submitted field as a
	 * "label: value" table, in the same shape (and using the same per-field
	 * rendering) as the paid add-on's `special( 'submission', ... )`.
	 *
	 * @param Epicformbuilder_Models_Submission $submission Submission to render.
	 * @param Epicformbuilder_Models_Form       $form Form the submission belongs to.
	 * @return string
	 */
	public function render_submission( Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ): string {
		$rows = [];

		foreach ( $form->json->steps as $step ) {
			foreach ( $step->fields as $field ) {
				if ( in_array( $field->component, Epicformbuilder_Models_Form_Json_Field::LAYOUT_FIELDS, true ) ) {
					continue;
				}

				$data     = $this->field_data( $field, $submission );
				$rendered = $this->render_field( $data, $form );

				if ( '' === $rendered ) {
					$rendered = '<em style="color: #bdbec6;">empty</em>';
				}

				$rows[] = sprintf(
					'<tr><td valign="middle" style="color: #aeb0ba; font-family: \'Helvetica Neue\',Helvetica,Arial,sans-serif; padding: 20px 30px; vertical-align: middle;">%1$s</td><td valign="middle" style="color: #50525e; font-family: \'Helvetica Neue\',Helvetica,Arial,sans-serif; padding: 20px 30px; vertical-align: middle; font-size: 14px;">%2$s</td></tr>',
					esc_html( $field->label ),
					$rendered
				);
			}
		}

		return '<table width="640" cellspacing="0" cellpadding="0" border="0" style="max-width: 640px; width: 100%; background-color: #FFFFFF;">' . implode( '', $rows ) . '</table>';
	}

	/**
	 * Builds one field's plain-array representation: its definition plus its
	 * submitted value. Public since 1.2.0 (the instant alerts render answers
	 * of fields without a tag too).
	 *
	 * @param Epicformbuilder_Models_Form_Json_Field $field Field definition.
	 * @param Epicformbuilder_Models_Submission      $submission Submission to read the value from.
	 * @return array
	 */
	public function field_data( Epicformbuilder_Models_Form_Json_Field $field, Epicformbuilder_Models_Submission $submission ): array {
		$data = [
			'id'        => $field->id,
			'component' => $field->component,
			'label'     => $field->label,
			'required'  => $field->required,
			'tag'       => $field->tag,
			'value'     => self::extract_by_id( $submission, $field->id ),
		];

		if ( isset( $field->options ) ) {
			$data['options'] = $field->options;
		}

		if ( isset( $field->format ) ) {
			$data['format'] = $field->format;
		}

		if ( isset( $field->currency ) ) {
			$data['currency'] = $field->currency;
		}

		if ( isset( $field->show_rich ) ) {
			$data['showRich'] = $field->show_rich;
		}

		// A File field's links need the submission (since 1.2.0).
		if ( Epicformbuilder_Models_Form_Json_Field::TYPE_FILE === $field->component ) {
			$data['submission'] = (string) $submission->uid;
		}

		return $data;
	}

	/**
	 * Renders a core field type's value.
	 *
	 * @param array $field Field data, as built by field_data().
	 * @param mixed $value The field's submitted value (already known not to be blank).
	 * @return string
	 */
	private function render_core_value( array $field, $value ): string {
		switch ( $field['component'] ) {

			case Epicformbuilder_Models_Form_Json_Field::TYPE_PARAGRAPH:
				// A rich paragraph's value was already constrained to a safe
				// HTML allowlist on the way in (Epicformbuilder_Services_Html_Sanitizer,
				// applied by the submission-create handler), so it is safe to
				// output as markup here, same as the add-on does. A plain
				// (non-rich) paragraph is stored byte-identical and must be
				// escaped like any other text answer.
				$rich = $field['showRich'] ?? true;
				return $rich ? (string) $value : esc_html( (string) $value );

			case Epicformbuilder_Models_Form_Json_Field::TYPE_CONSENT:
				// The add-on does not special-case Consent at all (it falls
				// through to its default: array/scalar passthrough), which
				// would print the raw PHP boolean ("1"/""). The brief leaves
				// this to our judgement ("yes/no ... or checked/unchecked");
				// Yes/No is picked here as the more readable option.
				return $value
					? esc_html__( 'Yes', 'epicforms' )
					: esc_html__( 'No', 'epicforms' );

			case Epicformbuilder_Models_Form_Json_Field::TYPE_DATE:
				return $this->render_date( $field, $value );

			case Epicformbuilder_Models_Form_Json_Field::TYPE_FILE:
				// Each file's name, linked to the administrators' download.
				return Epicformbuilder_Services_Files::email_html( $value, (string) ( $field['submission'] ?? '' ), (string) $field['id'] );

			case Epicformbuilder_Models_Form_Json_Field::TYPE_TIME:
				return $this->render_time( $field, $value );

			default:
				// Text, Email, Phone, FullName, FirstName, LastName,
				// Address1, Address2, City, State, Country, PostCode,
				// FreeText, Hidden: plain scalars, and Select/Radio when
				// their value is a single string. Checkbox (and a
				// multi-select) arrive here as an array of selected option
				// strings; each is escaped before being joined so one
				// selected option cannot inject markup into the joined list.
				if ( is_array( $value ) ) {
					return implode(
						', ',
						array_map(
							static fn( $item ) => esc_html( (string) $item ),
							$value
						)
					);
				}

				return esc_html( (string) $value );
		}
	}

	/**
	 * Formats a Date field's value in the site timezone, same mapping and
	 * fallback (`get_option( 'date_format' )`) as the add-on.
	 *
	 * @param array  $field Field data (needs 'format').
	 * @param string $value Raw ISO-8601 date/time value, as submitted by the datepicker.
	 * @return string
	 */
	private function render_date( array $field, $value ): string {
		try {
			$date = ( new DateTime( (string) $value ) )->setTimezone( wp_timezone() );
		} catch ( Exception $e ) {
			// Unparsable value (corrupt/legacy data): fall back to showing
			// it verbatim rather than losing the whole email over one field.
			return esc_html( (string) $value );
		}

		$format = $field['format'] ?? '';

		return esc_html( $date->format( $format && isset( self::DATE_FORMATS[ $format ] ) ? self::DATE_FORMATS[ $format ] : get_option( 'date_format' ) ) );
	}

	/**
	 * Formats a Time field's value in the site timezone, same mapping and
	 * fallback (`get_option( 'time_format' )`) as the add-on.
	 *
	 * @param array  $field Field data (needs 'format').
	 * @param string $value Raw ISO-8601 date/time value, as submitted by the datepicker.
	 * @return string
	 */
	private function render_time( array $field, $value ): string {
		try {
			$time = ( new DateTime( (string) $value ) )->setTimezone( wp_timezone() );
		} catch ( Exception $e ) {
			return esc_html( (string) $value );
		}

		$format = $field['format'] ?? '';

		return esc_html( $time->format( $format && isset( self::TIME_FORMATS[ $format ] ) ? self::TIME_FORMATS[ $format ] : get_option( 'time_format' ) ) );
	}

	/**
	 * Generic, safe rendering of a value whose field type core does not
	 * recognise - the default handed to the `epicforms_email_tag_value`
	 * filter. Deliberately kept in step with the dashboard's own
	 * `formatValue()` (src/admin/scenes/Dashboard/services/formatValue.ts):
	 * scalars pass through, arrays are flattened and joined with ", ", and
	 * an object-shaped value prefers its `name`/`label`, else a "key: value"
	 * summary of its own scalar entries.
	 *
	 * @param mixed $value Value to format.
	 * @return string Plain text (not yet escaped - callers escape it).
	 */
	private function format_value( $value ): string {
		if ( null === $value || '' === $value ) {
			return '';
		}

		if ( is_array( $value ) ) {
			if ( $this->is_list( $value ) ) {
				$parts = array_filter(
					array_map( [ $this, 'format_value' ], $value ),
					static fn( $part ) => '' !== $part
				);

				return implode( ', ', $parts );
			}

			if ( isset( $value['name'] ) && is_string( $value['name'] ) && '' !== $value['name'] ) {
				return $value['name'];
			}

			if ( isset( $value['label'] ) && is_string( $value['label'] ) && '' !== $value['label'] ) {
				return $value['label'];
			}

			$entries = [];

			foreach ( $value as $key => $item ) {
				if ( is_scalar( $item ) ) {
					$entries[] = "{$key}: {$item}";
				}
			}

			return implode( ', ', $entries );
		}

		return (string) $value;
	}

	/**
	 * Whether an array is a sequential (JSON-array-shaped) list, as opposed
	 * to an associative (JSON-object-shaped) one. PHP 7.4-compatible
	 * equivalent of `array_is_list()` (PHP 8.1+).
	 *
	 * @param array $value Array to check.
	 * @return bool
	 */
	private function is_list( array $value ): bool {
		return array_keys( $value ) === range( 0, count( $value ) - 1 );
	}

	/**
	 * Whether a submitted value should be treated as "nothing to show".
	 *
	 * Deliberately narrower than `empty()`: a legitimate answer of `"0"` or
	 * `0` (a text/number field) is not blank, and `false` (an explicitly
	 * unchecked Consent) is handled by its own case, not treated as blank.
	 *
	 * @param mixed $value Value to check.
	 * @return bool
	 */
	private function is_blank( $value ): bool {
		return null === $value || '' === $value || [] === $value;
	}
}
