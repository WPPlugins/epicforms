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
require_once __DIR__ . '/../services/class-epicformbuilder-services-form-changes.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';

class Epicformbuilder_Handlers_REST_API_Forms_Get implements Epicformbuilder_REST_API_Handler {

	/**
	 * Longest search text, in characters.
	 *
	 * @since 1.7.0
	 */
	const MAX_SEARCH = 100;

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

			$search = $request->get_param( 'search' );
			$search = is_string( $search ) ? mb_substr( trim( $search ), 0, self::MAX_SEARCH ) : '';

			$drafts = $form_draft_repository->all( $start, $limit, $search );
			$ids    = array_map( 'strval', array_keys( $drafts ) );

			// Fetch statistics for the forms.
			// The UTC days that hold the site's last 30 days (counted by hour in the view).
			$since        = ( new DateTime( 'today', wp_timezone() ) )->modify( '-30 days' )->setTimezone( new DateTimeZone( 'UTC' ) );
			$till         = ( new DateTime( 'now', new DateTimeZone( 'UTC' ) ) );
			$dates_filter = new Epicformbuilder_Repositories_Conditions_Form_Between_Dates( $ids, $since, $till );
			$statistics   = $statistics_repository->all( $dates_filter );

			return new WP_REST_Response( new Epicformbuilder_Views_Json_Forms( $drafts, $statistics, Epicformbuilder_Services_Form_Pages::links_for( $ids ), self::summaries( $drafts ) ) );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * Unread count, last entry and unpublished changes of each listed form.
	 *
	 * @since 1.7.0
	 *
	 * @param Epicformbuilder_Models_Form_Draft[] $drafts Drafts by uid.
	 *
	 * @return array<string, array{unread:int, last:?int, changes:bool}>
	 * @throws Exception If a stored date cannot be parsed.
	 */
	private static function summaries( array $drafts ): array {
		$form_factory = new Epicformbuilder_Factories_Form();
		$submissions  = new Epicformbuilder_Repositories_Submissions( $form_factory, new Epicformbuilder_Factories_Submission() );
		$forms        = new Epicformbuilder_Repositories_Forms( $form_factory );
		$summaries    = $submissions->per_form_summary( array_map( 'strval', array_keys( $drafts ) ) );

		foreach ( $drafts as $uid => $draft ) {
			// A never-published form has nothing to differ from.
			$changes = null !== $draft->published && Epicformbuilder_Services_Form_Changes::draft_differs( $draft, $forms->get( (string) $uid ) );

			$summaries[ (string) $uid ]['changes'] = $changes;
		}

		return $summaries;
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
