<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thrown when work needs an owner and there isn't one to name: the provider
 * answered null or something malformed, or the code runs inside
 * `Epicformbuilder_Owner::across_owners()`. The request is refused, never
 * treated as the empty owner.
 *
 * @since 1.6.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/owner
 */
class Epicformbuilder_Owner_Unknown extends RuntimeException {
}
