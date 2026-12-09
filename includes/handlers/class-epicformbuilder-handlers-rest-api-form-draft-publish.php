<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-captcha.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-alerts.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-logger.php';
/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
/* Factories. */
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
/* Views. */
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-form-draft.php';

class Epicformbuilder_Handlers_REST_API_Form_Draft_Publish implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$uid                   = $request->get_param( 'form' ) ?? '';
			$form_factory          = new Epicformbuilder_Factories_Form();
			$form_repository       = new Epicformbuilder_Repositories_Forms( $form_factory );
			$form_draft_repository = new Epicformbuilder_Repositories_Form_Drafts( $form_factory );

			// The caller's own draft, or nothing is published: a forms row is
			// only ever written for a uid whose draft the owner holds.
			$draft = $form_draft_repository->get( $uid );
			if ( $draft instanceof Epicformbuilder_Models_No_Form ) {
				return new WP_Error(
					'epicforms_rest_api_failure',
					'Form not found',
					[ 'status' => 404 ]
				);
			}

			$form = $form_repository->get( $uid );

			$today          = ( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) )->format( 'Y-m-d H:i:s' );
			$published_form = $form_factory->form(
				$draft->uid,
				$form->revision + 1,
				json_encode( $draft->json, JSON_UNESCAPED_SLASHES ),
				0,
				$today,
				$today
			);

			$output = $form_repository->upsert( $published_form );

			// Which captcha and alert providers forms use may have changed (privacy policy text).
			Epicformbuilder_Services_Captcha::forget_configured_providers();
			Epicformbuilder_Services_Alerts::forget_configured_providers();

			if ( $output ) {
				self::announce( $published_form );
			}

			return new WP_REST_Response( [ 'result' => $output ] );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * Tells add-ons a form was published. A listener that fails doesn't
	 * undo the publish: its error is logged.
	 *
	 * @param Epicformbuilder_Models_Form $form The new published version.
	 *
	 * @return void
	 */
	private static function announce( Epicformbuilder_Models_Form $form ): void {
		try {
			/**
			 * Fires after a form is published (from the editor, or by an AI
			 * agent through the Abilities API).
			 *
			 * Forget what you cached about published forms here, such as
			 * whether any form uses your service.
			 *
			 * @since 1.2.0
			 *
			 * @param Epicformbuilder_Models_Form $form The new published version.
			 */
			do_action( 'epicforms_form_published', $form );
		} catch ( Throwable $e ) {
			Epicformbuilder_Services_Logger::log( 'An add-on failed after a form was published: ' . $e->getMessage(), Epicformbuilder_Services_Logger::LEVEL_ERROR );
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
