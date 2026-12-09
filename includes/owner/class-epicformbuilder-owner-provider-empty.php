<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The default provider: an ordinary site has no owner.
 *
 * @since 1.6.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/owner
 */
final class Epicformbuilder_Owner_Provider_Empty implements Epicformbuilder_Owner_Provider {

	/**
	 * Always the empty owner.
	 *
	 * @since 1.6.0
	 *
	 * @return string
	 */
	public function current(): ?string {
		return '';
	}
}
