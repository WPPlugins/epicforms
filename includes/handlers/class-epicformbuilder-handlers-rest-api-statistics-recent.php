<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-statistics.php';

class Epicformbuilder_Handlers_REST_API_Statistics_Recent implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request
	 *
	 * @return WP_Error|WP_REST_Response
	 * @throws Exception
	 */
	public static function callback( WP_REST_Request $request ) {
		$statistics_repository = new Epicformbuilder_Repositories_Statistics();

		$start = ( new DateTime( 'now', new DateTimeZone( 'UTC' ) ) )->sub( new DateInterval( 'P2D' ) );
		$end   = ( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) );

		try {
			$statistics = $statistics_repository->get_recent( $start, $end );
			return new WP_REST_Response( $statistics );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	public static function schema(): array {
		return [];
	}
}
