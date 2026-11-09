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

	/**
	 * Who may use the admin endpoints: whoever may use the Epic Forms admin
	 * pages. Also the permission check of every Epic Forms ability
	 * (Epicformbuilder_Abilities), so agents can do nothing an administrator
	 * couldn't do in the dashboard.
	 *
	 * @since 1.2.0
	 *
	 * @return bool
	 */
	public static function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}
}
