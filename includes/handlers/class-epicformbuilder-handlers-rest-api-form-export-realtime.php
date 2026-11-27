<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-export.php';

class Epicformbuilder_Handlers_REST_API_Form_Export_Realtime implements Epicformbuilder_REST_API_Handler {

	/**
	 * Real-time export handler callback: runs the export
	 * (Epicformbuilder_Services_Export) and streams its progress to the
	 * browser as one JSON object per line.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return void
	 */
	public static function callback( WP_REST_Request $request ) {
		header( 'Content-Type: application/x-ndjson' );
		header( 'X-Accel-Buffering: no' );
		header( 'Cache-Control: no-cache' );

		$form_uid = $request->get_param( 'form' ) ?? '';
		$start    = DateTime::createFromFormat( '!Y-m-d', $request->get_param( 'start' ), new DateTimeZone( 'UTC' ) );
		$end      = DateTime::createFromFormat( '!Y-m-d', $request->get_param( 'end' ), new DateTimeZone( 'UTC' ) );

		$stream = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://output stream, not filesystem

		Epicformbuilder_Services_Export::run(
			$form_uid,
			$start,
			$end,
			static function ( string $export_uid, string $status, ?float $progress ) use ( $stream ) {
				self::output_stream( $stream, $export_uid, $status, $progress );
			}
		);

		die;
	}

	/**
	 * Returns /epicformbuilder/v1/config endpoint JSON schema
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}

	/**
	 * Output stream to the browser
	 *
	 * @param resource   $stream Output stream.
	 * @param string     $export_uid Export UID.
	 * @param string     $status Status.
	 * @param float|null $progress Progress.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private static function output_stream( $stream, string $export_uid, string $status, ?float $progress ) {
		fwrite( // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- php://output stream
			$stream,
			json_encode(
				[
					'export_uid' => $export_uid,
					'status'   => $status,
					'progress' => $progress ?? null,
				],
				JSON_UNESCAPED_SLASHES
			) . "\n"
		);
		@ob_flush();
		flush();
	}
}
