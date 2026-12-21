<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';

/**
 * Handler for GET /epicforms/v1.0.0/admin/submissions/summary.
 *
 * The Dashboard's status line: unread entries, today's entries (site time)
 * and the spam folder, across the owner's forms.
 *
 * @since 1.7.0
 */
class Epicformbuilder_Handlers_REST_API_Submissions_Summary implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response `{ unread, today, spam }`.
	 */
	public static function callback( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The interface passes it.
		try {
			$repository          = new Epicformbuilder_Repositories_Submissions( new Epicformbuilder_Factories_Form(), new Epicformbuilder_Factories_Submission() );
			list( $start, $end ) = self::today_utc();

			return new WP_REST_Response(
				[
					'unread' => $repository->count_unread(),
					'today'  => $repository->count_created_between( $start, $end ),
					'spam'   => $repository->count_spam( null ),
				]
			);
		} catch ( Throwable $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
		}
	}

	/**
	 * Today in the site's time zone, from midnight to the next midnight, in UTC.
	 *
	 * @since 1.7.0
	 *
	 * @return string[] `[ start, end ]` as `Y-m-d H:i:s` UTC.
	 */
	public static function today_utc(): array {
		$utc      = new DateTimeZone( 'UTC' );
		$midnight = new DateTimeImmutable( 'today', wp_timezone() );

		return [
			$midnight->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			$midnight->modify( '+1 day' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
		];
	}

	/**
	 * Returns the endpoint's JSON schema.
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}
}
