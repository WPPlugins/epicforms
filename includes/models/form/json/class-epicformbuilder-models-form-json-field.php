<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-models-form-json-part.php';

/**
 * Class Field represents base set of fields each component has
 * other fields will be added by this class's successors
 *
 * @IMPORTANT: do not change any property names, since replacing property names \
 *             will break react js frontend components
 *
 * @package models\Form\JsonV2
 */
class Epicformbuilder_Models_Form_Json_Field implements Epicformbuilder_Models_Form_Json_Part {

	public const LAYOUT_FIELDS = [
		self::TYPE_TITLE,
		self::TYPE_SUBTITLE,
		self::TYPE_BLANK,
		self::TYPE_FREE_TEXT,
		self::TYPE_STEPS,
		self::TYPE_SUBMIT,
		self::TYPE_TOTAL,
	];

	public const TYPE_TITLE         = 'Title';
	public const TYPE_SUBTITLE      = 'Subtitle';
	public const TYPE_BLANK         = 'Blank';
	public const TYPE_FREE_TEXT     = 'FreeText';
	public const TYPE_TEXT          = 'Text';
	public const TYPE_EMAIL         = 'Email';
	public const TYPE_PHONE         = 'Phone';
	public const TYPE_PARAGRAPH     = 'Paragraph';
	public const TYPE_CHECKBOX      = 'Checkbox';
	public const TYPE_RADIO         = 'Radio';
	public const TYPE_SELECT        = 'Select';
	public const TYPE_FILE          = 'File';
	public const TYPE_SIGNATURE     = 'Signature';
	public const TYPE_CONFIRM       = 'Confirm';
	public const TYPE_SUBMIT        = 'Submit';
	public const TYPE_FULL_NAME     = 'FullName';
	public const TYPE_FIRST_NAME    = 'FirstName';
	public const TYPE_LAST_NAME     = 'LastName';
	public const TYPE_ADDRESS_1     = 'Address1';
	public const TYPE_ADDRESS_2     = 'Address2';
	public const TYPE_COUNTRY       = 'Country';
	public const TYPE_STATE         = 'State';
	public const TYPE_CITY          = 'City';
	public const TYPE_POST_CODE     = 'PostCode';
	public const TYPE_PRICING       = 'Pricing';
	public const TYPE_TOTAL         = 'Total';
	public const TYPE_PRICE_CUSTOM  = 'PriceCustom';
	public const TYPE_PAYPAL        = 'PayPal';
	public const TYPE_STRIPE        = 'Stripe';
	public const TYPE_AUTHORIZE_NET = 'AuthorizeNet';
	public const TYPE_STEPS         = 'Steps';
	public const TYPE_DATE          = 'Date';
	public const TYPE_TIME          = 'Time';
	public const TYPE_HIDDEN        = 'Hidden';
	public const TYPE_AWS_S3_UPLOAD = 'AWSS3Upload';

	public const TYPE_CLOUDFLARE_R2_UPLOAD = 'CloudflareR2Upload';

	public const TYPE_GOOGLE_CLOUD_STORAGE = 'GoogleCloudStorage';

	public string $id = '';

	public string $component = '';

	public string $label = '';

	public bool $show_label = true;

	public string $placeholder = '';

	public string $hint = '';

	public bool $show_hint = true;

	public string $tag = '';

	public bool $required = true;

	public string $error_empty_data = '';

	public string $error_wrong_data = '';

	/**
	 * Frontend application uses SnakeCase variable notations,Serialises object to array providing property formatted names ( camel case ).
	 * so we must use JsonSerializable to prepare proper variable names for it.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return [
			'id'             => $this->id,
			'component'      => $this->component,
			'label'          => $this->label,
			'showLabel'      => $this->show_label,
			'placeholder'    => $this->placeholder,
			'hint'           => $this->hint,
			'showHint'       => $this->show_hint,
			'tag'            => $this->tag,
			'required'       => $this->required,
			'errorEmptyData' => $this->error_empty_data,
			'errorWrongData' => $this->error_wrong_data,
		];
	}
}
