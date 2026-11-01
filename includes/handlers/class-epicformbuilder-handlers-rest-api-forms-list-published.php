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

/**
 * Handler for the /epicformbuilder/v1/admin/forms/published endpoint.
 *
 * @since 1.0.0
 */
class Epicformbuilder_Handlers_REST_API_Forms_List_Published implements Epicformbuilder_REST_API_Handler {

	/**
	 * Returns a list of published forms with their UIDs and titles.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$start = intval( $request->get_param( 'start' ) ?? 0 );
			$limit = intval( $request->get_param( 'limit' ) ?? Epicformbuilder_Repositories_Form_Drafts::DEFAULT_LIMIT );

			$form_factory     = new Epicformbuilder_Factories_Form();
			$forms_repository = new Epicformbuilder_Repositories_Forms( $form_factory );

			$forms = array_reduce(
				$forms_repository->published( $start, $limit ),
				function ( $acc, $form ) {
					$acc[] = [
						'uid'   => $form->uid,
						'title' => $form->json->title ?? '',
					];
					return $acc;
				},
				[]
			);
			return new WP_REST_Response( $forms );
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
