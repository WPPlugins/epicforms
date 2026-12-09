<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/**
 * Epicformbuilder_Handlers_REST_API_Log_Files
 */
class Epicformbuilder_Handlers_REST_API_Log_Files implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback function
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 * @throws Exception Exception.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$dir   = new DirectoryIterator( Epicformbuilder_Services_Logger::directory() );
			$files = [];

			foreach ( $dir as $fileinfo ) {
				if ( $fileinfo->isFile() ) {
					$files[] = [
						'name'  => $fileinfo->getFilename(),
						'size'  => $fileinfo->getSize(),
						'mtime' => $fileinfo->getMTime(),
					];
				}
			}

			usort( $files, fn( $a, $b ) => $b['mtime'] <=> $a['mtime'] );

			$output = [];
			foreach ( $files as $f ) {
				$output[] = [
					'file'     => $f['name'],
					'download' => Epicformbuilder_Services_Uploads::download_url( 'logs', $f['name'] ),
					'size'     => size_format( $f['size'] ),
					'mtime'    => wp_date( 'Y-m-d H:i:s', $f['mtime'] ),
				];
			}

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
					'type'       => 'array',
					'items'      => [
						'type' => 'object',
						'properties' => [
							'name'  => [
								'description' => esc_html__( 'Log file name.', 'epicforms' ),
								'type'        => 'string',
							],
							'full_name'  => [
								'description' => esc_html__( 'Log file full name with path.', 'epicforms' ),
								'type'        => 'string',
								'readonly'    => true,
							],
							'size'  => [
								'description' => esc_html__( 'Log file size in a form of `size_format` output (e.g. KB, MB, GB, etc.).', 'epicforms' ),
								'type'        => 'integer',
							],
							'mtime' => [
								'description' => esc_html__( 'Last modified time (Y-m-d H:i:s).', 'epicforms' ),
								'type'        => 'string',
							],
						],
						'required' => [ 'name', 'size', 'mtime' ],
					],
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
