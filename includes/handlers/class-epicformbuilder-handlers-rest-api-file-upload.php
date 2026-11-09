<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * REST API: Epicformbuilder_Handlers_REST_API_File_Upload class
 *
 * @package Epicformbuilder\REST_API
 */

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-upload-guard.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-upload-rules.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-file-types.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-file-storage.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-pending-values.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-logger.php';

/**
 * Handler for POST /epicforms/v1.0.0/public/form/{form}/field/{field}/upload.
 *
 * Public: a visitor adds a file to a File field of a published form
 * (multipart/form-data, the file under `file`). Authorised by the signed
 * submission token (Epicformbuilder_Services_Upload_Guard). The file is
 * checked against the field's limits and the site-wide type list using its
 * real bytes, stored with the field's storage backend under a random name,
 * and recorded as a pending value - the submission later keeps only items
 * the server recorded, never what the browser claims.
 *
 * Answer: `{ id, name, size, type }`, the item the browser keeps in the
 * field's value (and sends back to remove it).
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_REST_API_File_Upload implements Epicformbuilder_REST_API_Handler {

	/**
	 * Test seam for is_uploaded_file(): the suite's fixtures are plain temp
	 * files, not PHP-managed uploads. Never swapped in production.
	 *
	 * @var callable
	 */
	public static $is_uploaded_file = 'is_uploaded_file';

	/**
	 * Stores one uploaded file.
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

		$files = $request->get_file_params();
		$file  = isset( $files['file'] ) && is_array( $files['file'] ) ? $files['file'] : null;
		$error = null !== $file && isset( $file['error'] ) ? (int) $file['error'] : null;

		if ( null === $file || UPLOAD_ERR_OK !== $error ) {
			// PHP itself refused the file for its size (upload_max_filesize).
			if ( in_array( $error, [ UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ], true ) ) {
				return Epicformbuilder_Services_Upload_Rules::too_large();
			}

			return self::no_file();
		}

		$tmp_path      = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
		$original_name = isset( $file['name'] ) ? (string) $file['name'] : '';

		// Never touch a path the request merely claims is an upload.
		if ( '' === $tmp_path || ! call_user_func( self::$is_uploaded_file, $tmp_path ) ) {
			return self::no_file();
		}

		$backend = Epicformbuilder_Services_File_Storage::for_field( $ctx['field'] );

		if ( null === $backend ) {
			Epicformbuilder_Services_Logger::log(
				sprintf( 'A File field uses the storage "%s", which is not available; the upload was refused.', Epicformbuilder_Services_File_Storage::field_storage( $ctx['field'] ) ),
				Epicformbuilder_Services_Logger::LEVEL_ERROR
			);

			return new WP_Error(
				'epicforms_file_storage_unavailable',
				__( 'File uploads are not available on this form right now.', 'epicforms' ),
				[ 'status' => 503 ]
			);
		}

		$extension = Epicformbuilder_Services_File_Types::extension_for_upload( $tmp_path, $original_name );

		if ( null === $extension ) {
			return Epicformbuilder_Services_Upload_Rules::type_refused();
		}

		$mime     = Epicformbuilder_Services_File_Types::content_type( $extension );
		$size     = (int) filesize( $tmp_path ); // The real bytes, never the declared size.
		$recorded = Epicformbuilder_Services_Upload_Guard::recorded( $ctx );

		$refusal = Epicformbuilder_Services_Upload_Rules::check_candidate( $ctx['field'], $recorded, $extension, $mime )
			?? Epicformbuilder_Services_Upload_Rules::check_size( $ctx['field'], $recorded, $size );

		if ( null !== $refusal ) {
			return $refusal;
		}

		$id      = wp_generate_uuid4();
		$name    = Epicformbuilder_Services_File_Types::display_name( $original_name, $id . '.' . $extension );
		$locator = null;

		try {
			$locator = $backend->put(
				$tmp_path,
				[
					'name'         => $id . '.' . $extension,
					'display_name' => $name,
					'type'         => $mime,
					'size'         => $size,
					'form'         => $ctx['form_uid'],
					'field'        => $ctx['field_id'],
				],
				$ctx['field']
			);
		} catch ( Throwable $e ) {
			$locator = new WP_Error( 'epicforms_file_storage_failed', __( 'The file could not be uploaded. Please try again.', 'epicforms' ), [ 'status' => 500 ] );

			Epicformbuilder_Services_Logger::log(
				sprintf( 'Storing an upload failed (storage: %1$s, %2$s).', $backend->id(), get_class( $e ) ),
				Epicformbuilder_Services_Logger::LEVEL_ERROR
			);
		}

		if ( ! is_array( $locator ) ) {
			return is_wp_error( $locator ) ? self::visitor_error( $locator ) : self::storage_failed();
		}

		$value = [
			'id'   => $id,
			'name' => $name,
			'size' => $size,
			'type' => $mime,
		];

		$meta = [
			'component' => Epicformbuilder_Models_Form_Json_Field::TYPE_FILE,
			'storage'   => $backend->id(),
			'locator'   => $locator,
		];

		if ( ! Epicformbuilder_Services_Pending_Values::put( $ctx['token'], $ctx['field_id'], $id, $value, $meta ) ) {
			// No row means nothing could ever delete the file: undo it.
			$backend->delete( $locator );

			return new WP_Error(
				'epicforms_pending_value_not_recorded',
				__( 'This file could not be processed. Please try uploading it again.', 'epicforms' ),
				[ 'status' => 500 ]
			);
		}

		// Two uploads of one session can both pass the checks before either
		// records; whichever finds the field over a limit afterwards backs its
		// own item out again (the release deletes the file).
		$after  = Epicformbuilder_Services_Upload_Guard::recorded( $ctx );
		$others = $after;
		unset( $others[ $id ] );

		$refusal = count( $after ) > Epicformbuilder_Services_Upload_Rules::max_files( $ctx['field'] )
			? new WP_Error( 'epicforms_too_many_files', __( 'No more files can be added to this field.', 'epicforms' ), [ 'status' => 400 ] )
			: Epicformbuilder_Services_Upload_Rules::check_size( $ctx['field'], $others, $size );

		if ( null !== $refusal ) {
			if ( ! Epicformbuilder_Services_Pending_Values::release( $ctx['token']->uid, $ctx['field_id'], $id ) ) {
				$backend->delete( $locator );
			}

			return $refusal;
		}

		return new WP_REST_Response( $value );
	}

	/**
	 * Returns the endpoint's JSON schema.
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}

	/**
	 * A backend's error as the visitor sees it: its message, status 4xx/5xx
	 * kept, never anything else.
	 *
	 * @param WP_Error $error Backend error.
	 *
	 * @return WP_Error
	 */
	private static function visitor_error( WP_Error $error ): WP_Error {
		$data   = (array) $error->get_error_data();
		$status = isset( $data['status'] ) && (int) $data['status'] >= 400 ? (int) $data['status'] : 500;

		return new WP_Error( 'epicforms_file_storage_failed', $error->get_error_message(), [ 'status' => $status ] );
	}

	/**
	 * The fixed refusal when no usable file was sent.
	 *
	 * @return WP_Error
	 */
	private static function no_file(): WP_Error {
		return new WP_Error(
			'epicforms_file_missing',
			__( 'Please choose a file to upload.', 'epicforms' ),
			[ 'status' => 400 ]
		);
	}

	/**
	 * The fixed storage failure.
	 *
	 * @return WP_Error
	 */
	private static function storage_failed(): WP_Error {
		return new WP_Error(
			'epicforms_file_storage_failed',
			__( 'The file could not be uploaded. Please try again.', 'epicforms' ),
			[ 'status' => 500 ]
		);
	}
}
