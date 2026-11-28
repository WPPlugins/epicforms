<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a form's draft differs from its published version.
 *
 * The editor asks on load, so it can say "Published" or "Unpublished
 * changes" before the owner touches anything. The two forms are compared as
 * data (key order doesn't matter), leaving out the `published` stamp the
 * draft view adds.
 *
 * @since 1.5.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Form_Changes {

	/**
	 * Whether the draft differs from the published form.
	 *
	 * @param Epicformbuilder_Models_Forms $draft     The stored draft.
	 * @param Epicformbuilder_Models_Forms $published The latest published revision, or a No_Form.
	 * @return bool True when there is no published version, or it differs from the draft.
	 */
	public static function draft_differs( Epicformbuilder_Models_Forms $draft, Epicformbuilder_Models_Forms $published ): bool {
		if ( $published instanceof Epicformbuilder_Models_No_Form ) {
			return true;
		}
		if ( $draft instanceof Epicformbuilder_Models_No_Form ) {
			return false;
		}

		return self::comparable( $draft->json ) != self::comparable( $published->json ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- arrays compared regardless of key order.
	}

	/**
	 * The form as plain data, ready to compare.
	 *
	 * @param mixed $json A decoded form.
	 * @return array The form as an associative array without its `published` stamp.
	 */
	private static function comparable( $json ): array {
		$data = json_decode( (string) wp_json_encode( $json ), true );
		if ( ! is_array( $data ) ) {
			return [];
		}
		unset( $data['published'] );
		return $data;
	}
}
