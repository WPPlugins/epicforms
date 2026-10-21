<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Server-side allowlist for submitted rich text.
 *
 * The submission endpoint is public by design, so its payload is whatever an
 * attacker chooses to POST rather than whatever the editor produced. The
 * dashboard sanitises again before rendering; this pass keeps the payload out
 * of the database in the first place, so every later consumer — exports, email
 * notifications, addons — starts from constrained markup.
 *
 * Kept deliberately in step with the client allowlist in
 * `src/common/services/HtmlSanitizer.ts`.
 *
 * @package Epicformbuilder\Services
 */
class Epicformbuilder_Services_Html_Sanitizer {

	/**
	 * CSS properties permitted inside a `style` attribute.
	 *
	 * WordPress's own list is too permissive for this purpose: it allows
	 * `position`, so a submitted answer could store `position: fixed` and
	 * overlay whatever renders it. Only what Quill writes is kept.
	 *
	 * @var string[]
	 */
	private const ALLOWED_CSS = [
		'color',
		'background-color',
		'text-align',
		'text-decoration',
		'font-family',
		'font-size',
		'font-weight',
		'font-style',
		'direction',
	];

	/**
	 * Tags and attributes permitted in a rich paragraph answer.
	 *
	 * `wp_kses()` routes any `style` value through `safecss_filter_attr()`,
	 * which applies WordPress's own CSS property allowlist, and rejects unsafe
	 * URL protocols in `href` and `src`.
	 *
	 * @return array
	 */
	public static function allowed_html(): array {
		$inline = [
			'class' => true,
			'style' => true,
		];

		return [
			'p'          => $inline,
			'div'        => $inline,
			'span'       => $inline,
			'br'         => [],
			'hr'         => [],
			'strong'     => [],
			'b'          => [],
			'em'         => [],
			'i'          => [],
			'u'          => [],
			's'          => [],
			'strike'     => [],
			'sub'        => [],
			'sup'        => [],
			'h1'         => $inline,
			'h2'         => $inline,
			'h3'         => $inline,
			'h4'         => $inline,
			'h5'         => $inline,
			'h6'         => $inline,
			'ol'         => $inline,
			'ul'         => $inline,
			'li'         => $inline,
			'blockquote' => $inline,
			'pre'        => $inline,
			'code'       => $inline,
			'a'          => [
				'class'  => true,
				'href'   => true,
				'target' => true,
				'rel'    => true,
			],
			'img'        => [
				'class'  => true,
				'style'  => true,
				'src'    => true,
				'alt'    => true,
				'width'  => true,
				'height' => true,
			],
		];
	}

	/**
	 * Constrains the rich-text answers in a submission payload.
	 *
	 * Only fields the form defines as rich paragraphs are touched. Every other
	 * answer is left byte-identical on purpose: those values are rendered as
	 * text, never as markup, and running them through a tag stripper would
	 * quietly eat legitimate content — `strip_tags()` turns "5 < 6 and 7 > 6"
	 * into "5  6".
	 *
	 * @param array                        $values Decoded submission payload, keyed by field id.
	 * @param Epicformbuilder_Models_Forms $form   Form the submission belongs to.
	 *
	 * @return array
	 */
	public static function sanitize_submission( array $values, Epicformbuilder_Models_Forms $form ): array {
		$ids = self::rich_paragraph_ids( $form );

		if ( empty( $ids ) ) {
			return $values;
		}

		$allowed     = self::allowed_html();
		$css_allowed = static fn(): array => self::ALLOWED_CSS;

		add_filter( 'safe_style_css', $css_allowed );

		try {
			foreach ( $ids as $id ) {
				if ( isset( $values[ $id ] ) && is_string( $values[ $id ] ) ) {
					$values[ $id ] = wp_kses( $values[ $id ], $allowed );
				}
			}
		} finally {
			remove_filter( 'safe_style_css', $css_allowed );
		}

		return $values;
	}

	/**
	 * Collects the ids of fields whose answers the dashboard renders as markup.
	 *
	 * @param Epicformbuilder_Models_Forms $form Form to inspect.
	 *
	 * @return string[]
	 */
	private static function rich_paragraph_ids( Epicformbuilder_Models_Forms $form ): array {
		// A submission can arrive for a form that no longer resolves, in which
		// case there is no field list to consult.
		if ( ! isset( $form->json ) || ! isset( $form->json->steps ) ) {
			return [];
		}

		$ids = [];

		foreach ( $form->json->steps as $step ) {
			foreach ( $step->fields as $field ) {
				if ( Epicformbuilder_Models_Form_Json_Field::TYPE_PARAGRAPH !== $field->component ) {
					continue;
				}

				// `show_rich` lives on the paragraph subclass; a plain textarea
				// answer is text and needs no HTML allowlist.
				if ( isset( $field->show_rich ) && ! $field->show_rich ) {
					continue;
				}

				$ids[] = $field->id;
			}
		}

		return $ids;
	}
}
