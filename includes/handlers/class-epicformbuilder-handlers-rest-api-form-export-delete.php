<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-exports.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-uploads.php';

/**
 * Handler for DELETE /epicforms/v1.0.0/admin/forms/{form}/exports/{export}.
 *
 * Deletes one of the current owner's exports of that form: its file, then
 * its record. Anything else (another form's, another owner's, already
 * deleted) is a 404. When the file can't be removed the record stays and the
 * answer is a 500, so the file isn't left behind with nothing pointing to it.
 *
 * @since 1.7.0
 */
class Epicformbuilder_Handlers_REST_API_Form_Export_Delete implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response `{ result: true }`.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$form   = (string) ( $request->get_param( 'form' ) ?? '' );
			$uid    = (string) ( $request->get_param( 'export' ) ?? '' );
			$repo   = new Epicformbuilder_Repositories_Exports();
			$export = '' === $uid ? null : $repo->get( $uid );

			if ( null === $export || (string) ( $export['form_uid'] ?? '' ) !== $form ) {
				return new WP_Error( 'epicforms_export_not_found', __( 'This export no longer exists.', 'epicforms' ), [ 'status' => 404 ] );
			}

			$file = basename( (string) ( $export['file'] ?? '' ) );
			$path = '' === $file ? null : Epicformbuilder_Services_Uploads::protected_file( 'exports', $file );

			if ( null !== $path ) {
				wp_delete_file( $path );

				// The record is the only way to find the file again: keep it
				// while the file stays, so deleting can be tried again.
				if ( file_exists( $path ) ) {
					return new WP_Error( 'epicforms_export_file_kept', __( 'The export file couldn’t be removed from the server, so the export is still listed. Try deleting it again later.', 'epicforms' ), [ 'status' => 500 ] );
				}
			}

			$repo->delete( $uid );

			return new WP_REST_Response( [ 'result' => true ] );
		} catch ( Throwable $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
		}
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
