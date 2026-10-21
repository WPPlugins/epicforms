<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-model.php';

/**
 * Empty form response object.
 */
class Epicformbuilder_Models_No_Submission implements Epicformbuilder_Model {

	public string $uid;

	/**
	 * NoForm constructor.
	 *
	 * @param string $uid
	 */
	public function __construct( string $uid ) {
		$this->uid = $uid;
	}
}
