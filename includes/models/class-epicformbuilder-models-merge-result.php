<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outcome of merging a client payload with the values the server recorded.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/models
 */
class Epicformbuilder_Models_Merge_Result {

	/**
	 * The submission payload to store.
	 *
	 * @var array
	 */
	public array $json;

	/**
	 * Items the server recorded that the visitor did not keep.
	 *
	 * Each entry is [ 'field_id' => string, 'item_key' => string ].
	 *
	 * @var array
	 */
	public array $released;

	/**
	 * Constructor.
	 *
	 * @param array $json     Merged payload.
	 * @param array $released Items to release.
	 */
	public function __construct( array $json, array $released ) {
		$this->json     = $json;
		$this->released = $released;
	}
}
