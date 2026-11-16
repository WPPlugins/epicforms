<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The REST controller of the form page post type (`/wp/v2/epicforms_page`).
 *
 * Reading form pages over REST needs `edit_pages`: the block editor and the
 * admin use these routes, visitors have no use for them, and only someone
 * with a page's link should reach it. The check lives on the controller, so
 * it holds however the route is written (WordPress matches routes without
 * regard to case). The revisions and autosaves routes check `edit_post` on
 * the page themselves.
 *
 * @since 1.3.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Form_Page_REST_Controller extends WP_REST_Posts_Controller {

	/**
	 * Lists form pages only for users who may edit pages.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return true|WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return self::forbidden();
		}

		return parent::get_items_permissions_check( $request );
	}

	/**
	 * Shows a form page only to users who may edit pages.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return bool|WP_Error
	 */
	public function get_item_permissions_check( $request ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return self::forbidden();
		}

		return parent::get_item_permissions_check( $request );
	}

	/**
	 * The refusal: 401 for a visitor, 403 for a signed-in user.
	 *
	 * @return WP_Error
	 */
	private static function forbidden(): WP_Error {
		return new WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to do that.', 'epicforms' ),
			[ 'status' => rest_authorization_required_code() ]
		);
	}
}
