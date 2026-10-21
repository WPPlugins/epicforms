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
 * EpicFormBuilder Mode.
 *
 * Export model.
 */
class Epicformbuilder_Models_Export implements Epicformbuilder_Model {

	public const STATUS_STARTED = 0;

	public const STATUS_FAILED = 1;

	public const STATUS_FINISHED = 2;

	public string $uid;

	public string $form_uid;

	public DateTime $from_utc;

	public DateTime $to_utc;

	public ?string $file;

	public int $items = 0;

	public int $status;

	public DateTime $started_utc;

	public ?DateTime $finished_utc;
}
