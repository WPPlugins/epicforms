<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * EpicFormBuilder Model.
 *
 * @package epicformbuilder/models
 */

require_once __DIR__ . '/../class-epicformbuilder-model.php';

/**
 * EpicFormBuilder Model.
 *
 * Form submission model.
 *
 * @property string                           uid
 * @property string                           form_uid
 * @property int                              revision
 * @property Epicformbuilder_Models_Form_Json json
 * @property bool                             is_deleted
 * @property ?DateTimeInterface               viewed_utc
 * @property DateTimeInterface                created_utc
 * @property ?int                             serial_monthly_form_total
 * @property ?int                             serial_monthly_total
 */
class Epicformbuilder_Models_Submission implements Epicformbuilder_Model {

	/**
	 * Statistics record ID.
	 *
	 * @var string
	 */
	public string $uid;

	/**
	 * Form ID.
	 *
	 * @var string
	 */
	public string $form_uid;

	/**
	 * Form revision number.
	 *
	 * @var int
	 */
	public int $revision = 1;

	/**
	 * Submission data.
	 *
	 * @var array
	 */
	public array $json = [];

	/**
	 * Whether the submission has been deleted flag.
	 *
	 * @var bool
	 */
	public bool $is_deleted;

	/**
	 * Date when the submission was viewed.
	 *
	 * @var DateTimeInterface|null
	 */
	public ?DateTimeInterface $viewed_utc;

	/**
	 * Date when the submission was created.
	 *
	 * @var DateTimeInterface
	 */
	public DateTimeInterface $created_utc;

	/**
	 * Serial number of the submission for the form for the month.
	 *
	 * @var int|null
	 */
	public ?int $serial_monthly_form_total;

	/**
	 * Serial number of the submission for the month.
	 *
	 * @var int|null
	 */
	public ?int $serial_monthly_total;
}
