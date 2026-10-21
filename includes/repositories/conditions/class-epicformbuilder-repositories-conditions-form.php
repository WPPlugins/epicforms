<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-repositories-condition.php';

class Epicformbuilder_Repositories_Conditions_Form implements Epicformbuilder_Repositories_Condition {

	/** @var string[] */
	private $uid;

	public function __construct( array $uid ) {
		$this->uid = $uid;
	}

	/**
	 * @return string[]
	 */
	public function get(): array {
		return $this->uid;
	}
}
