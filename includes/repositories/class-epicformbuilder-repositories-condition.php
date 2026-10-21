<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface Epicformbuilder_Repositories_Condition {
	/**
	 * @return mixed
	 */
	public function get();
}
