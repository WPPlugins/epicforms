<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-repositories-condition.php';

class Epicformbuilder_Repositories_Conditions_Deleted implements Epicformbuilder_Repositories_Condition {

	private bool $deleted;

	public function __construct( bool $deleted = false ) {
		$this->deleted = $deleted;
	}

	public function get(): bool {
		return $this->deleted;
	}
}
