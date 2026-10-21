<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-field.php';

/**
 * Decides what each form field type means for privacy.
 *
 * The exporter and the eraser both defer to this class, so the judgement
 * "is this personal data, and what do we do with it" exists in exactly one
 * place and cannot drift between the two paths.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/privacy
 */
class Epicformbuilder_Privacy_Classifier {

	/** Identifies the data subject. Used to match a submission to an email. */
	public const CATEGORY_IDENTITY = 'identity';

	/** Directly identifying, but not used for matching. */
	public const CATEGORY_PERSONAL = 'personal';

	/** Unbounded prose that routinely contains identifying detail. */
	public const CATEGORY_FREE_TEXT = 'free_text';

	/** Biometric. */
	public const CATEGORY_BIOMETRIC = 'biometric';

	/** A stored object that lives outside the database. */
	public const CATEGORY_FILE = 'file';

	/** Contents unknown to us by construction. */
	public const CATEGORY_OPAQUE = 'opaque';

	/** A bounded choice or computed number, not identifying on its own. */
	public const CATEGORY_STRUCTURED = 'structured';

	/** Owned by an addon, which decides via epicforms_privacy_erase_submission. */
	public const CATEGORY_ADDON = 'addon';

	/** Presentational; the visitor never enters a value. */
	public const CATEGORY_LAYOUT = 'layout';

	/** No classification. Callers must fail closed. */
	public const CATEGORY_UNKNOWN = 'unknown';

	/**
	 * Component type => category, for everything that is not a layout field.
	 *
	 * Layout fields are resolved from
	 * Epicformbuilder_Models_Form_Json_Field::LAYOUT_FIELDS instead of being
	 * restated here, so a new layout type is classified correctly without
	 * anyone remembering to touch this file.
	 *
	 * @since 1.0.0
	 * @var array<string, string>
	 */
	private static array $map = [
		Epicformbuilder_Models_Form_Json_Field::TYPE_EMAIL => self::CATEGORY_IDENTITY,

		Epicformbuilder_Models_Form_Json_Field::TYPE_PHONE => self::CATEGORY_PERSONAL,
		Epicformbuilder_Models_Form_Json_Field::TYPE_FULL_NAME => self::CATEGORY_PERSONAL,
		Epicformbuilder_Models_Form_Json_Field::TYPE_FIRST_NAME => self::CATEGORY_PERSONAL,
		Epicformbuilder_Models_Form_Json_Field::TYPE_LAST_NAME => self::CATEGORY_PERSONAL,
		Epicformbuilder_Models_Form_Json_Field::TYPE_ADDRESS_1 => self::CATEGORY_PERSONAL,
		Epicformbuilder_Models_Form_Json_Field::TYPE_ADDRESS_2 => self::CATEGORY_PERSONAL,
		Epicformbuilder_Models_Form_Json_Field::TYPE_CITY  => self::CATEGORY_PERSONAL,
		Epicformbuilder_Models_Form_Json_Field::TYPE_STATE => self::CATEGORY_PERSONAL,
		Epicformbuilder_Models_Form_Json_Field::TYPE_POST_CODE => self::CATEGORY_PERSONAL,
		Epicformbuilder_Models_Form_Json_Field::TYPE_COUNTRY => self::CATEGORY_PERSONAL,

		Epicformbuilder_Models_Form_Json_Field::TYPE_TEXT  => self::CATEGORY_FREE_TEXT,
		Epicformbuilder_Models_Form_Json_Field::TYPE_PARAGRAPH => self::CATEGORY_FREE_TEXT,

		Epicformbuilder_Models_Form_Json_Field::TYPE_SIGNATURE => self::CATEGORY_BIOMETRIC,

		Epicformbuilder_Models_Form_Json_Field::TYPE_FILE  => self::CATEGORY_FILE,
		Epicformbuilder_Models_Form_Json_Field::TYPE_AWS_S3_UPLOAD => self::CATEGORY_FILE,
		Epicformbuilder_Models_Form_Json_Field::TYPE_CLOUDFLARE_R2_UPLOAD => self::CATEGORY_FILE,
		Epicformbuilder_Models_Form_Json_Field::TYPE_GOOGLE_CLOUD_STORAGE => self::CATEGORY_FILE,

		Epicformbuilder_Models_Form_Json_Field::TYPE_HIDDEN => self::CATEGORY_OPAQUE,

		Epicformbuilder_Models_Form_Json_Field::TYPE_CHECKBOX => self::CATEGORY_STRUCTURED,
		Epicformbuilder_Models_Form_Json_Field::TYPE_RADIO => self::CATEGORY_STRUCTURED,
		Epicformbuilder_Models_Form_Json_Field::TYPE_SELECT => self::CATEGORY_STRUCTURED,
		Epicformbuilder_Models_Form_Json_Field::TYPE_CONFIRM => self::CATEGORY_STRUCTURED,
		Epicformbuilder_Models_Form_Json_Field::TYPE_DATE  => self::CATEGORY_STRUCTURED,
		Epicformbuilder_Models_Form_Json_Field::TYPE_TIME  => self::CATEGORY_STRUCTURED,
		Epicformbuilder_Models_Form_Json_Field::TYPE_PRICING => self::CATEGORY_STRUCTURED,
		Epicformbuilder_Models_Form_Json_Field::TYPE_PRICE_CUSTOM => self::CATEGORY_STRUCTURED,

		Epicformbuilder_Models_Form_Json_Field::TYPE_PAYPAL => self::CATEGORY_ADDON,
		Epicformbuilder_Models_Form_Json_Field::TYPE_STRIPE => self::CATEGORY_ADDON,
		Epicformbuilder_Models_Form_Json_Field::TYPE_AUTHORIZE_NET => self::CATEGORY_ADDON,
	];

	/**
	 * Categorises a component type.
	 *
	 * @since 1.0.0
	 *
	 * @param string $component Component type, e.g. 'Email'.
	 *
	 * @return string One of the CATEGORY_* constants.
	 */
	public static function categorize( string $component ): string {
		if ( in_array( $component, Epicformbuilder_Models_Form_Json_Field::LAYOUT_FIELDS, true ) ) {
			return self::CATEGORY_LAYOUT;
		}

		return self::$map[ $component ] ?? self::CATEGORY_UNKNOWN;
	}

	/**
	 * Whether a field of this type can be used to match a data subject.
	 *
	 * @since 1.0.0
	 *
	 * @param string $component Component type.
	 *
	 * @return bool
	 */
	public static function is_identity( string $component ): bool {
		return self::CATEGORY_IDENTITY === self::categorize( $component );
	}

	/**
	 * Returns the value to store in place of $value when erasing.
	 *
	 * Categories that are kept return $value unchanged, so a caller can
	 * apply this to every field without first asking whether it should.
	 *
	 * CATEGORY_FILE returns an empty string: removing the stored object is
	 * the eraser's job (it needs the bucket locator), but the reference in
	 * the submission goes either way.
	 *
	 * @since 1.0.0
	 *
	 * @param string $component Component type.
	 * @param mixed  $value     Currently stored value.
	 *
	 * @return mixed Replacement value.
	 */
	public static function anonymize( string $component, $value ) {
		switch ( self::categorize( $component ) ) {
			case self::CATEGORY_IDENTITY:
				return wp_privacy_anonymize_data( 'email', is_string( $value ) ? $value : '' );

			case self::CATEGORY_PERSONAL:
				return wp_privacy_anonymize_data( 'text', is_string( $value ) ? $value : '' );

			case self::CATEGORY_FREE_TEXT:
				return wp_privacy_anonymize_data( 'longtext', is_string( $value ) ? $value : '' );

			case self::CATEGORY_BIOMETRIC:
			case self::CATEGORY_OPAQUE:
			case self::CATEGORY_FILE:
				return '';

			default:
				// Structured, addon-owned, layout and unknown are left alone.
				// Unknown is never silently wiped — the eraser refuses the
				// whole submission instead (spec 5.5).
				return $value;
		}
	}
}
