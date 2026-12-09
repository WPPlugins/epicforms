<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-statistics.php';

/**
 * Epicformbuilder_Handlers_REST_API_Log_File_Chunk
 */
class Epicformbuilder_Handlers_REST_API_Log_File_Chunk implements Epicformbuilder_REST_API_Handler {

	private const MAX_CHUNK_SIZE = 1024 * 15; // 15KB

	/**
	 * Callback function
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 * @throws Exception Exception.
	 */
	public static function callback( WP_REST_Request $request ) {
		// A bare file name, so the request can't step out of the current owner's log folder (since 1.6.0).
		$name   = basename( (string) ( $request->get_param( 'file' ) ?? '' ) );
		$offset = $request->get_param( 'offset' ) ?? '';
		$file   = Epicformbuilder_Services_Logger::directory() . '/' . $name;
		try {
			if ( '' === $name || ! is_file( $file ) ) {
				return new WP_Error(
					'epicforms_rest_api_failure',
					'Log file not found.',
					[ 'status' => 404 ]
				);
			}

			$handle = fopen( $file, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- needs fseek for chunked reads
			if ( ! $handle ) {
				return new WP_Error(
					'epicforms_rest_api_failure',
					'Could not open the file.',
					[ 'status' => 404 ]
				);
			}

			fseek( $handle, $offset );
			$data = fread( $handle, self::MAX_CHUNK_SIZE ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

			$end = ( $offset + strlen( $data ) ) >= filesize( $file );

			$output = [
				'chunk'  => $data,
				'offset' => $offset + strlen( $data ),
				'end'    => $end,
			];
			return new WP_REST_Response( $output );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * Returns JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [
			// This tells the spec of JSON Schema we are using, which is draft 4.
			'$schema' => 'http://json-schema.org/draft-04/schema#',
			'oneOf'   => [
				[
					// The title property marks the identity of the resource.
					'title'      => 'config',
					'type'       => 'object',
					'properties' => [],
				],
				[
					'title'      => 'error',
					'type'       => 'object',
					'properties' => [
						'code'    => [
							'description' => esc_html__( 'Response error code.', 'epicforms' ),
							'type'        => 'string',
							'readonly'    => true,
						],
						'message' => [
							'description' => esc_html__( 'Response error message.', 'epicforms' ),
							'type'        => 'string',
							'readonly'    => true,
						],
						'data'    => [
							'description' => esc_html__( 'Additional response data.', 'epicforms' ),
							'type'        => [ 'null', 'string', 'array', 'object' ],
							'readonly'    => true,
						],
					],
				],
			],
		];
	}
}
