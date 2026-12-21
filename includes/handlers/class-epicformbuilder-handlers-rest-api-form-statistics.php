<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-statistics.php';
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-statistics.php';
require_once __DIR__ . '/../repositories/conditions/class-epicformbuilder-repositories-conditions-form-between-dates.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-export.php';

class Epicformbuilder_Handlers_REST_API_Form_Statistics implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$form   = (string) ( $request->get_param( 'form' ) ?? '' );
			$first  = (string) $request->get_param( 'start' );
			$last   = (string) $request->get_param( 'end' );
			$bounds = Epicformbuilder_Services_Export::site_days( $first, $last );

			if ( null === $bounds || $first > $last ) {
				return new WP_Error( 'epicforms_invalid_dates', __( 'Give the first and last day as YYYY-MM-DD, the first on or before the last.', 'epicforms' ), [ 'status' => 400 ] );
			}

			// Days on the site's clock (as Export reads them). Statistics are
			// kept per UTC day in UTC hours: read every UTC day the period touches.
			list( $from, $to ) = $bounds;
			$utc               = new DateTimeZone( 'UTC' );
			$start             = DateTime::createFromFormat( '!Y-m-d', $first, $utc );
			$end               = DateTime::createFromFormat( '!Y-m-d', $last, $utc );

			$statistics_repository = new Epicformbuilder_Repositories_Statistics();
			$statistics            = $statistics_repository->all(
				new Epicformbuilder_Repositories_Conditions_Form_Between_Dates( [ $form ], $from, $to ),
				function( $statistics ) {
					/** @var Epicformbuilder_Models_Statistics $statistics */
					return $statistics->created_utc->format( 'Y-m-d' );
				}
			);
			// Spam is counted over the same moments.
			$submissions = new Epicformbuilder_Repositories_Submissions( new Epicformbuilder_Factories_Form(), new Epicformbuilder_Factories_Submission() );
			$spam        = $submissions->count_spam_between(
				$form,
				$from->format( 'Y-m-d H:i:s' ),
				( clone $to )->modify( '+1 second' )->format( 'Y-m-d H:i:s' )
			);

			$output = new Epicformbuilder_Views_Json_Statistics( $start, $end, $statistics, $spam, wp_timezone() );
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
