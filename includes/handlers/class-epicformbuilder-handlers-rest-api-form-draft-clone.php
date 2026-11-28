<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Symfony\Component\Uid\Uuid;

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
/* Factories. */
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
/* Views. */
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-form-draft.php';

class Epicformbuilder_Handlers_REST_API_Form_Draft_Clone implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$uid         = $request->get_param( 'form' ) ?? '';
			$title       = $request->get_param( 'title' ) ?? '';
			$description = $request->get_param( 'description' ) ?? '';

			$form_factory          = new Epicformbuilder_Factories_Form();
			$form_draft_repository = new Epicformbuilder_Repositories_Form_Drafts( $form_factory );
			$statistics_repository = new Epicformbuilder_Repositories_Statistics();

			$source_form = $form_draft_repository->get( $uid );

			if ( Epicformbuilder_Models_No_Form::class === get_class( $source_form ) ) {
				return new WP_Error(
					'epicforms_rest_api_failure',
					'Form Draft not found.',
					[ 'status' => 404 ]
				);
			}

			$problems = Epicformbuilder_Services_Form_Creation::problems( 'duplicate', [ 'from' => $source_form->uid ] );
			if ( [] !== $problems ) {
				return Epicformbuilder_Services_Form_Creation::refusal( $problems );
			}

			$new_form                    = clone $source_form;
			$new_form->uid               = Uuid::v4()->toRfc4122();
			$new_form->created_utc       = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
			$new_form->updated_utc       = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
			$new_form->published         = null;
			$new_form->is_deleted        = 0;
			$new_form->json->id          = $new_form->uid;
			// phpcs:ignore Universal.Operators.DisallowShortTernary.Found
			$new_form->json->title       = $title ?: $new_form->json->title . ' (copy)';
			$new_form->json->description = $description ?: $new_form->json->description;

			// Fetch statistics for the forms.
			$since        = ( new DateTime( '1 month ago', new DateTimeZone( 'UTC' ) ) );
			$till         = ( new DateTime( 'now', new DateTimeZone( 'UTC' ) ) );
			$dates_filter = new Epicformbuilder_Repositories_Conditions_Form_Between_Dates( [ $new_form->uid ], $since, $till );
			$statistics   = $statistics_repository->all( $dates_filter );

			$output = $form_draft_repository->upsert( $new_form )
				? new Epicformbuilder_Views_Json_Forms( [ $new_form ], $statistics )
				: new Epicformbuilder_Models_No_Form( $new_form->uid );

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
	 * Returns /epicformbuilder/v1/config endpoint JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}
}
