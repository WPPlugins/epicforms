<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-services-tag-values.php';
require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-action.php';

/**
 * Service class for handling tags in email templates and other content.
 *
 * Core renders every mention span (`<span class="mention" data-id="...">`)
 * it recognises itself - a field's own tag, or the built-in `submission`
 * tag - so free sites get filled-in notification emails without the paid
 * `epicforms-notification` add-on. The add-on's own
 * `epicforms_tags_apply_to_email_message` filter still runs afterwards,
 * unchanged, for backward compatibility: with the add-on active it only
 * ever sees spans core left unresolved (there are none, once core knows
 * every field's tag), and without it, core has already done the rendering.
 *
 * The per-field rendering itself lives in Epicformbuilder_Services_Tag_Values;
 * this class only walks the DOM and substitutes the resolved values.
 */
class Epicformbuilder_Services_Tags {

	/**
	 * Replaces all the found tags with their corresponding layouts and data
	 *
	 * @param string                            $body The body content containing tags to be replaced.
	 * @param Epicformbuilder_Models_Submission $submission The submission object containing data for replacement.
	 * @param Epicformbuilder_Models_Form       $form The form object associated with the submission.
	 * @return string
	 * @throws Exception Exception.
	 */
	public function apply( string $body, Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ): string {
		$body = $this->render( $body, $submission, $form );

		return apply_filters( 'epicforms_tags_apply_to_email_message', $body, $submission, $form );
	}

	/**
	 * Resolves every mention span core recognises (a field's own tag, or the
	 * built-in `submission` tag) to its rendered value. A mention whose tag
	 * matches nothing - a deleted field, a stale/typo'd tag - is left
	 * untouched, so clear() removes it afterwards exactly as before.
	 *
	 * @param string                            $body Body content containing tags to be replaced.
	 * @param Epicformbuilder_Models_Submission $submission Submission the values come from.
	 * @param Epicformbuilder_Models_Form       $form Form the submission belongs to.
	 * @return string
	 */
	private function render( string $body, Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ): string {
		$values = new Epicformbuilder_Services_Tag_Values();

		$dom = new DOMDocument( '1.0', 'UTF-8' );

		$internal_errors = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $body );
		libxml_clear_errors();
		libxml_use_internal_errors( $internal_errors );

		$xpath = new DOMXPath( $dom );
		$tags  = $xpath->query( '//span[@class="mention"]' );

		$fields_by_tag = $values->fields_by_tag( $submission, $form );

		$targets      = [];
		$replacements = [];
		$counter      = 0;

		/**
		 * Loop through each mention, resolve it, and swap the DOM node for a
		 * unique placeholder text node. The final string substitution
		 * happens after saveHTML() (not here), because a resolved value can
		 * itself be markup (a rich Paragraph answer, or an add-on's link) -
		 * inserting that through a DOM text node would HTML-escape it.
		 *
		 * @var DOMNode $tag
		 */
		foreach ( $tags as $tag ) {
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$data_id = $tag->attributes->getNamedItem( 'data-id' );

			if ( null === $data_id ) {
				continue;
			}

			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$target = $data_id->nodeValue;

			if ( in_array( $target, Epicformbuilder_Models_Form_Json_Action::BUILT_IN_TAGS, true ) ) {
				$rendered = $values->render_submission( $submission, $form );
			} elseif ( isset( $fields_by_tag[ $target ] ) ) {
				$rendered = $values->render_field( $fields_by_tag[ $target ], $form );
			} else {
				// Unknown tag: leave the span in place for clear() to strip.
				continue;
			}

			$placeholder = '[#epicforms-tag-' . ( $counter++ ) . '#]';

			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$tag->parentNode->replaceChild( $dom->createTextNode( $placeholder ), $tag );

			$targets[]      = $placeholder;
			$replacements[] = $rendered;
		}

		$output = $dom->saveHTML( $dom->getElementsByTagName( 'body' )->item( 0 ) );

		// strtr(), not str_replace(): str_replace() with parallel arrays scans
		// its own output as it goes, so a rendered value that happens to
		// contain a later placeholder's literal text (e.g. a Text answer of
		// "[#epicforms-tag-1#]") would get replaced a second time. strtr()
		// with a map does every substitution in a single left-to-right pass
		// over the original string, so already-substituted text is never
		// rescanned.
		$output = strtr( $output, array_combine( $targets, $replacements ) );

		/* need to remove <body></body> wrapper before return */
		return str_replace( array( '<body>', '</body>' ), '', $output );
	}

	/**
	 * Replaces all the tags with empty strings
	 *
	 * @param string $body The body content to clear tags from.
	 * @return string
	 */
	public function clear( string $body ): string {
		$dom = new DOMDocument( '1.0', 'UTF-8' );

		$internal_errors = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $body );
		libxml_clear_errors();
		libxml_use_internal_errors( $internal_errors );

		$xpath = new DOMXPath( $dom );
		$tags  = $xpath->query( '//span[@class="mention"]' );
		/**
		 * Loop through each tag and replace it with an empty string
		 *
		 * @var DOMNode $tag
		 */
		foreach ( $tags as $tag ) {
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$tag->parentNode->replaceChild( $dom->createTextNode( '' ), $tag );
		}

		/* need to remove <body></body> wrapper before return */
		return str_replace(
			array( '<body>', '</body>' ),
			'',
			$dom->saveHTML( $dom->getElementsByTagName( 'body' )->item( 0 ) )
		);
	}
}
