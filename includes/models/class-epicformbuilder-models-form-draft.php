<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-model.php';
require_once __DIR__ . '/class-epicformbuilder-models-forms.php';

class Epicformbuilder_Models_Form_Draft implements Epicformbuilder_Model, Epicformbuilder_Models_Forms {

	public string $uid;

	/** @var Epicformbuilder_Models_Form_Json */
	public Epicformbuilder_Models_Form_Payload $json;

	public int $is_deleted;

	public DateTime $created_utc;

	public DateTime $updated_utc;

	public ?DateTimeInterface $published = null;
}
