<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
/* Data filters. */
require_once __DIR__ . '/../repositories/conditions/class-epicformbuilder-repositories-conditions-form-between-dates.php';
/* Data models. */
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';

/** View */
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-form-for-public.php';

require_once __DIR__ . '/../services/class-epicformbuilder-services-submission-token.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-availability.php';
require_once __DIR__ . '/../class-epicformbuilder-rest-admin-controller.php';

/**
 * Handler for GET /epicforms/v1.0.0/form/{form}.
 */
class Epicformbuilder_Handlers_REST_API_Form_Get implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback function
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		// Route params only: get_param() would return a JSON/query-string
		// value ahead of the URL segment on every HTTP method.
		$uid = $request->get_url_params()['form'] ?? '';
		try {
			$form_factory    = new Epicformbuilder_Factories_Form();
			$form_repository = new Epicformbuilder_Repositories_Forms( $form_factory );

			$form = $form_repository->get( $uid );

			// A deleted form keeps its rows (soft delete), so it must be
			// filtered here or it would still render and mint tokens.
			$found = Epicformbuilder_Models_No_Form::class !== get_class( $form )
				&& empty( $form->is_deleted );

			$output = $found
				? new Epicformbuilder_Views_Json_Form_For_Public( $form->json )
				: new stdClass();

			$serves = $found;

			if ( $found ) {
				// A signed-in visitor is known at load, so a per-person limit
				// shows now; a guest is only known by the email they type.
				$state = Epicformbuilder_Services_Availability::state( $form, get_current_user_id() );
				$owner = Epicformbuilder_REST_Admin_Controller::can_manage();

				if ( Epicformbuilder_Services_Availability::OPEN !== $state['code'] ) {
					$closed = [
						'code'    => $state['code'],
						'message' => $state['message'],
					];

					if ( $owner ) {
						$closed['note'] = self::owner_note( $state );
					}

					if ( $owner && '1' === (string) $request->get_param( 'preview' ) ) {
						// An owner's preview (the editors) still gets the form,
						// to show it under the state.
						$output = array_merge( $output->jsonSerialize(), [ 'closed' => $closed ] );
					} else {
						// Nothing of the form and no submission token: a closed
						// form gives a visitor its message and nothing else.
						$output = [ 'closed' => $closed ];
						$serves = false;
					}
				}
			}

			$response = new WP_REST_Response( $output );

			if ( $serves ) {
				// The renderer needs an identifier for the submission it is about to
				// prepare, so uploads and payments can be attached to it before that
				// submission exists. It travels as a header to leave the form JSON
				// contract untouched, and must never be cached: a shared token would
				// hand several visitors the same submission. Issued only when the
				// form actually resolves, so a bogus or deleted form UID cannot mint
				// a token the submission endpoint would later have to fend off.
				$response->header( 'X-Epicforms-Submission', Epicformbuilder_Services_Submission_Token::issue( $uid ) );
			}

			$response->header( 'Cache-Control', 'no-store' );

			return $response;
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * The line only the form's owner sees beside a closed form.
	 *
	 * @param array $state The form's state.
	 *
	 * @return string
	 */
	private static function owner_note( array $state ): string {
		$note = __( 'Visitors see this message. Change it in the form\'s General settings.', 'epicforms' );

		return '' === $state['reason'] ? $note : rtrim( $state['reason'], '.' ) . '. ' . $note;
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
