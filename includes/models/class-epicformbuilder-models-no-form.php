<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-model.php';
require_once __DIR__ . '/class-epicformbuilder-models-forms.php';

/**
 * Empty form response object.
 */
class Epicformbuilder_Models_No_Form implements Epicformbuilder_Model, Epicformbuilder_Models_Forms {

	public string $uid;

	public int $revision = 0;

	/**
	 * NoForm constructor.
	 *
	 * @param string $uid
	 */
	public function __construct( string $uid ) {
		$this->uid = $uid;
	}
}
