<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-model.php';
require_once __DIR__ . '/class-epicformbuilder-models-forms.php';
require_once __DIR__ . '/form/class-epicformbuilder-models-form-json.php';
require_once __DIR__ . '/form/class-epicformbuilder-models-form-payload.php';

class Epicformbuilder_Models_Form implements Epicformbuilder_Model, Epicformbuilder_Models_Forms {

	public string $uid;

	public int $revision = 1;

	public Epicformbuilder_Models_Form_Payload $json;

	public int $is_deleted;

	public DateTime $created_utc;

	public DateTime $updated_utc;
}
