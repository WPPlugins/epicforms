<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface Epicformbuilder_Builder {

	public function create( string $type ): Epicformbuilder_Builder;

	public function get();
}
