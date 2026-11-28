<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Symfony\Component\Uid\Uuid;

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-statistics.php';
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-forms.php';
require_once __DIR__ . '/../repositories/conditions/class-epicformbuilder-repositories-conditions-form-between-dates.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';
require_once __DIR__ . '/../templates/class-epicformbuilder-templates-form-structure.php';

class Epicformbuilder_Handlers_REST_API_Form_Create implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$name           = $request->get_param( 'name' ) ?? '';
			$description    = $request->get_param( 'description' ) ?? '';
			$template_alias = $request->get_param( 'alias' ) ?? '';

			$problems = Epicformbuilder_Services_Form_Creation::problems( 'new', [ 'alias' => $template_alias ? $template_alias : 'contact' ] );
			if ( [] !== $problems ) {
				return Epicformbuilder_Services_Form_Creation::refusal( $problems );
			}

			$uid = Uuid::v4()->toRfc4122();

			$form_structure = Epicformbuilder_Templates_Form_Structure::get_form_structure_by_alias(
				$template_alias ? $template_alias : 'contact',
				$uid,
				$name,
				$description
			);

			$output = self::save_new( $uid, $form_structure );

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
	 * Saves a new form's draft: the dashboard's New form and the Abilities
	 * API's create-form.
	 *
	 * @since 1.2.0
	 *
	 * @param string $uid            Form UID.
	 * @param array  $form_structure Form JSON.
	 *
	 * @return Epicformbuilder_Models_Forms The draft, or Epicformbuilder_Models_No_Form when it couldn't be saved.
	 * @throws Exception If the form JSON can't be read.
	 */
	public static function save_new( string $uid, array $form_structure ): Epicformbuilder_Models_Forms {
		$form_factory          = new Epicformbuilder_Factories_Form();
		$form_draft_repository = new Epicformbuilder_Repositories_Form_Drafts( $form_factory );

		$today = ( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) )->format( 'Y-m-d H:i:s' );

		$form_draft = $form_factory->draft(
			$uid,
			json_encode(
				$form_structure,
				JSON_UNESCAPED_SLASHES
			),
			0,
			$today,
			$today
		);

		return $form_draft_repository->upsert( $form_draft )
			? $form_draft
			: new Epicformbuilder_Models_No_Form( 'new' );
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
