<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-field.php';
require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-action.php';
require_once __DIR__ . '/class-epicformbuilder-services-tag-values.php';

/**
 * Plain-text `#tag` templates: a message typed as text (an instant alert, a
 * success message) with each field's `#tag` replaced by its answer.
 *
 * Answers read as they do in the emails: each is rendered by
 * Epicformbuilder_Services_Tag_Values (so an add-on's field, a payment say,
 * goes through `epicforms_email_tag_value`) and turned into plain text.
 * `#submission` becomes every answer, one "Label: answer" per line. A tag
 * that names no field is left as typed.
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Text_Tags {

	/**
	 * Field components never put in a text: a drawn signature is an image,
	 * and a password must not travel anywhere.
	 *
	 * @var string[]
	 */
	public const NOT_IN_TEXT = [ Epicformbuilder_Models_Form_Json_Field::TYPE_SIGNATURE, 'Password' ];

	/**
	 * Longest answer in a text, in characters.
	 *
	 * @var int
	 */
	public const ANSWER_MAX = 500;

	/**
	 * The template with each `#tag` replaced by its answer and `#submission`
	 * by every given answer.
	 *
	 * @param string                            $template   Plain-text template.
	 * @param Epicformbuilder_Models_Submission $submission The stored submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 * @param array|null                        $answers    The answers, when the caller already has them (see answers()).
	 *
	 * @return string Plain text.
	 */
	public static function fill( string $template, $submission, $form, ?array $answers = null ): string {
		$answers = $answers ?? self::answers( $submission, $form );
		$by_tag  = [];

		foreach ( $answers as $answer ) {
			if ( '' !== $answer['tag'] ) {
				$by_tag[ $answer['tag'] ] = $answer['value'];
			}
		}

		$all = implode( "\n", array_map( [ self::class, 'line' ], self::given( $answers ) ) );

		// The longest known tag at the start of the word wins, so "#name-" or
		// "#email_" (a tag followed by punctuation) still resolves.
		return (string) preg_replace_callback(
			'/#([A-Za-z0-9_-]+)/',
			static function ( array $m ) use ( $by_tag, $all ): string {
				for ( $length = strlen( $m[1] ); $length > 0; $length-- ) {
					$tag  = substr( $m[1], 0, $length );
					$rest = substr( $m[1], $length );

					if ( isset( $by_tag[ $tag ] ) ) {
						return $by_tag[ $tag ] . $rest;
					}

					if ( in_array( $tag, Epicformbuilder_Models_Form_Json_Action::BUILT_IN_TAGS, true ) ) {
						return $all . $rest;
					}
				}

				return $m[0];
			},
			$template
		);
	}

	/**
	 * Each answerable field of the form, in order, with its answer as plain
	 * text ('' when not answered).
	 *
	 * @param Epicformbuilder_Models_Submission $submission The stored submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 *
	 * @return array<int, array{tag: string, label: string, value: string}>
	 */
	public static function answers( $submission, $form ): array {
		$values  = new Epicformbuilder_Services_Tag_Values();
		$answers = [];

		foreach ( (array) ( $form->json->steps ?? [] ) as $step ) {
			foreach ( (array) ( $step->fields ?? [] ) as $field ) {
				if (
					! $field instanceof Epicformbuilder_Models_Form_Json_Field
					|| in_array( $field->component, Epicformbuilder_Models_Form_Json_Field::LAYOUT_FIELDS, true )
					|| in_array( $field->component, self::NOT_IN_TEXT, true )
				) {
					continue;
				}

				$label = self::text( (string) $field->label, 100 );

				$answers[] = [
					'tag'   => (string) $field->tag,
					'label' => '' !== $label ? $label : $field->component,
					// The email tag rendering (HTML), as plain text.
					'value' => self::plain( $values->render_field( $values->field_data( $field, $submission ), $form ), self::ANSWER_MAX ),
				];
			}
		}

		return $answers;
	}

	/**
	 * The answers that were given.
	 *
	 * @param array $answers As answers() returns them.
	 *
	 * @return array
	 */
	public static function given( array $answers ): array {
		return array_values( array_filter( $answers, static fn( array $answer ): bool => '' !== $answer['value'] ) );
	}

	/**
	 * One answer as "Label: answer".
	 *
	 * @param array $answer One of answers().
	 *
	 * @return string
	 */
	public static function line( array $answer ): string {
		return $answer['label'] . ': ' . $answer['value'];
	}

	/**
	 * HTML (or text) as plain text: tags out (paragraphs and line breaks
	 * become new lines), entities decoded, control and direction-override
	 * characters out, cut to a length.
	 *
	 * @param string $html Rendered value.
	 * @param int    $max  Longest result.
	 *
	 * @return string
	 */
	public static function plain( string $html, int $max ): string {
		$text = (string) preg_replace( '~<br\s*/?>|</(?:p|div|li|h[1-6]|tr)>~i', "\n", $html );
		$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = trim( (string) preg_replace( "/\n{3,}/", "\n\n", self::plain_text( $text ) ) );

		return self::cut( $text, $max );
	}

	/**
	 * Plain text (a title, a label) on one line, cut to a length.
	 *
	 * @param string $text Text.
	 * @param int    $max  Longest result.
	 *
	 * @return string
	 */
	public static function text( string $text, int $max ): string {
		return self::cut( trim( (string) preg_replace( '/\s+/u', ' ', self::plain_text( $text ) ) ), $max );
	}

	/**
	 * Text without control characters (new lines and tabs stay) and without
	 * the invisible characters that reverse how text reads.
	 *
	 * @param string $text Text.
	 *
	 * @return string
	 */
	public static function plain_text( string $text ): string {
		$text = str_replace( [ "\r\n", "\r" ], "\n", wp_check_invalid_utf8( $text, true ) );

		return (string) preg_replace( '/[\x{0}-\x{8}\x{B}-\x{1F}\x{7F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $text );
	}

	/**
	 * Text cut to a length, with an ellipsis when cut.
	 *
	 * @param string $text Text.
	 * @param int    $max  Longest result, ellipsis included.
	 *
	 * @return string
	 */
	public static function cut( string $text, int $max ): string {
		return mb_strlen( $text ) > $max ? rtrim( mb_substr( $text, 0, max( 0, $max - 1 ) ) ) . '…' : $text;
	}
}
