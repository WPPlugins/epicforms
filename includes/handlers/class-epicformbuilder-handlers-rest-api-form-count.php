<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-export.php';

/**
 * Handler for GET /epicforms/v1.0.0/admin/forms/{form}/count/{start}/{end}.
 *
 * How many inbox entries an export of those days would hold (spam isn't
 * exported), for the Export tab's button. Days are `Y-m-d` on the site's
 * clock, the whole of each, as the export takes them: the same query the
 * export counts its rows with.
 *
 * @since 1.7.0
 */
class Epicformbuilder_Handlers_REST_API_Form_Count implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response `{ count }`.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			// The days the export takes, on the site's clock, read the way it reads them.
			$range = Epicformbuilder_Services_Export::site_days( (string) $request->get_param( 'start' ), (string) $request->get_param( 'end' ) );

			if ( null === $range || $range[1] < $range[0] ) {
				return new WP_Error( 'epicforms_invalid_dates', __( 'Pick an end date on or after the start.', 'epicforms' ), [ 'status' => 400 ] );
			}

			$repository = new Epicformbuilder_Repositories_Submissions( new Epicformbuilder_Factories_Form(), new Epicformbuilder_Factories_Submission() );

			return new WP_REST_Response(
				[
					'count' => $repository->get_number_of_submissions_in_range( (string) $request->get_param( 'form' ), $range[0], $range[1] ),
				]
			);
		} catch ( Throwable $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
		}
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
