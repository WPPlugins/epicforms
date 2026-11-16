<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../repositories/conditions/class-epicformbuilder-repositories-conditions-form-between-dates.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-statistics.php';
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-forms.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-form-pages.php';

class Epicformbuilder_Handlers_REST_API_Forms_Get implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$start = intval( $request->get_param( 'start' ) ?? 0 );
			$limit = intval( $request->get_param( 'limit' ) ?? Epicformbuilder_Repositories_Form_Drafts::DEFAULT_LIMIT );

			$form_factory          = new Epicformbuilder_Factories_Form();
			$form_draft_repository = new Epicformbuilder_Repositories_Form_Drafts( $form_factory );
			$statistics_repository = new Epicformbuilder_Repositories_Statistics();

			$drafts     = $form_draft_repository->all( $start, $limit );
			$ids        = array_keys( $drafts );

			// Fetch statistics for the forms.
			$since        = ( new DateTime( '1 month ago', new DateTimeZone( 'UTC' ) ) );
			$till         = ( new DateTime( 'now', new DateTimeZone( 'UTC' ) ) );
			$dates_filter = new Epicformbuilder_Repositories_Conditions_Form_Between_Dates( $ids, $since, $till );
			$statistics   = $statistics_repository->all( $dates_filter );

			return new WP_REST_Response( new Epicformbuilder_Views_Json_Forms( $drafts, $statistics, Epicformbuilder_Services_Form_Pages::links_for( $ids ) ) );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * Returns /epicformbuilder/v1/config endpoint JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}
}
