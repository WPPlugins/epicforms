<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-statistics.php';
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-statistics.php';
require_once __DIR__ . '/../repositories/conditions/class-epicformbuilder-repositories-conditions-form-between-dates.php';

class Epicformbuilder_Handlers_REST_API_Form_Statistics implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$form  = $request->get_param( 'form' ) ?? '';
			$start = DateTime::createFromFormat( '!Y-m-d', $request->get_param( 'start' ), new DateTimeZone( 'UTC' ) );
			$end   = DateTime::createFromFormat( '!Y-m-d', $request->get_param( 'end' ), new DateTimeZone( 'UTC' ) );

			$statistics_repository = new Epicformbuilder_Repositories_Statistics();
			$statistics            = $statistics_repository->all(
				new Epicformbuilder_Repositories_Conditions_Form_Between_Dates( [ $form ], $start, $end ),
				function( $statistics ) {
					/** @var Epicformbuilder_Models_Statistics $statistics */
					return $statistics->created_utc->format( 'Y-m-d' );
				}
			);
			$output = new Epicformbuilder_Views_Json_Statistics( $start, $end, $statistics );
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
	 * Returns /epicforms/v1.0.0/forms/<form>/statistics/<start>/<end> endpoint JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}
}
