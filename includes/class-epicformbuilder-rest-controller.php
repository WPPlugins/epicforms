<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Epic Forms Builder plugin config REST API endpoints
 *
 * @author Epic Solutions Limited
 * @version 1.0.0
 * @package Epic Forms Builder
 */

/**
 * Epicformbuilder_REST_Controller class
 */
class Epicformbuilder_REST_Controller extends WP_REST_Controller {

	public const API_VERSION = 'v1.0.0';

	public function __construct() {
		$this->namespace = 'epicforms/' . self::API_VERSION;
	}
}
