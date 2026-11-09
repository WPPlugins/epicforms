<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * REST API: Epicformbuilder_Handlers_REST_API_File_Remove class
 *
 * @package Epicformbuilder\REST_API
 */

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-upload-guard.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-pending-values.php';

/**
 * Handler for POST /epicforms/v1.0.0/public/form/{form}/field/{field}/remove.
 *
 * Public: the visitor removed a file they uploaded before submitting. Body
 * `{ id }`. Drops this session's recorded item (freeing its count and size
 * slot); the release deletes the stored file. Another session's items are
 * unreachable: the release is scoped by the verified token's uid.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_REST_API_File_Remove implements Epicformbuilder_REST_API_Handler {

	/**
	 * Removes one recorded upload.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function callback( WP_REST_Request $request ) {
		$ctx = Epicformbuilder_Services_Upload_Guard::check( $request );

		if ( is_wp_error( $ctx ) ) {
			return $ctx;
		}

		$body = $request->get_json_params();
		$id   = is_array( $body ) && isset( $body['id'] ) && is_string( $body['id'] ) ? $body['id'] : '';

		if ( 1 !== preg_match( '/^[0-9a-f-]{36}$/D', $id ) ) {
			return new WP_Error( 'epicforms_file_missing', __( 'No file was specified.', 'epicforms' ), [ 'status' => 400 ] );
		}

		return new WP_REST_Response( [ 'removed' => Epicformbuilder_Services_Pending_Values::release( $ctx['token']->uid, $ctx['field_id'], $id ) ] );
	}

	/**
	 * Returns the endpoint's JSON schema.
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}
}
