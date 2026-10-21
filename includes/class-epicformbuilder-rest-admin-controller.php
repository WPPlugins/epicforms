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

require_once __DIR__ . '/../includes/class-epicformbuilder-rest-controller.php';

/**
 * Epicformbuilder_REST_Controller class
 */
class Epicformbuilder_REST_Admin_Controller extends Epicformbuilder_REST_Controller {

	public function __construct() {
		parent::__construct();
		$this->namespace .= '/admin';
	}
}
