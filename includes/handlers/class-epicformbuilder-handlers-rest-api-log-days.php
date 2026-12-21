<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/**
 * Epicformbuilder_Handlers_REST_API_Log_Days: the log files the current owner can download.
 *
 * @since 1.7.0
 */
class Epicformbuilder_Handlers_REST_API_Log_Days implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback function
	 *
	 * @since 1.7.0
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told; Owner_Rest answers 403.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			// The logger falls back to the install folder when the owner can't
			// be told; a download list must never do that.
			Epicformbuilder_Owner::current();

			$days = [];

			foreach ( new DirectoryIterator( Epicformbuilder_Services_Logger::directory() ) as $file ) {
				// Y-m-d-<12 hex>.log, or the older Y-m-d.log.
				if ( ! $file->isFile() || 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?:-[0-9a-f]{12})?\.log$/D', $file->getFilename(), $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
					continue;
				}

				$days[] = [
					'day'      => "$m[1]-$m[2]-$m[3]",
					'name'     => $file->getFilename(),
					'size'     => (int) $file->getSize(),
					'download' => Epicformbuilder_Services_Uploads::download_url( 'logs', $file->getFilename() ),
				];
			}

			usort( $days, static fn( $a, $b ) => [ $b['day'], $a['name'] ] <=> [ $a['day'], $b['name'] ] );

			return new WP_REST_Response( $days );
		} catch ( Epicformbuilder_Owner_Unknown $e ) {
			// Owner_Rest turns it into the 403.
			throw $e;
		} catch ( Exception $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
		}
	}

	/**
	 * Returns JSON schema
	 *
	 * @since 1.7.0
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [
			'$schema' => 'http://json-schema.org/draft-04/schema#',
			'oneOf'   => [
				[
					'title' => 'log-days',
					'type'  => 'array',
					'items' => [
						'type'       => 'object',
						'properties' => [
							'day'      => [
								'description' => esc_html__( 'The day the file covers (Y-m-d).', 'epicforms' ),
								'type'        => 'string',
							],
							'name'     => [
								'description' => esc_html__( 'Log file name.', 'epicforms' ),
								'type'        => 'string',
							],
							'size'     => [
								'description' => esc_html__( 'Log file size in bytes.', 'epicforms' ),
								'type'        => 'integer',
							],
							'download' => [
								'description' => esc_html__( 'Address to download the file from.', 'epicforms' ),
								'type'        => 'string',
							],
						],
						'required'   => [ 'day', 'name', 'size', 'download' ],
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
