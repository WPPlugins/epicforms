<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-captcha.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-alerts.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-logger.php';
/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
/* Data filters. */
require_once __DIR__ . '/../repositories/conditions/class-epicformbuilder-repositories-conditions-form-between-dates.php';
/* Data models. */
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';

class Epicformbuilder_Handlers_REST_API_Form_Delete implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		$uid = $request->get_param( 'form' ) ?? '';
		try {
			$form_factory          = new Epicformbuilder_Factories_Form();
			$form_draft_repository = new Epicformbuilder_Repositories_Form_Drafts( $form_factory );

			$output = $form_draft_repository->delete( $uid );

			// Which captcha and alert providers forms use may have changed (privacy policy text).
			Epicformbuilder_Services_Captcha::forget_configured_providers();
			Epicformbuilder_Services_Alerts::forget_configured_providers();

			if ( $output ) {
				self::announce( (string) $uid );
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
	 * Tells add-ons a form was deleted. A listener that fails doesn't undo
	 * the delete: its error is logged.
	 *
	 * @param string $uid The form's UID.
	 *
	 * @return void
	 */
	private static function announce( string $uid ): void {
		try {
			/**
			 * Fires after a form (its draft and its published versions) is
			 * deleted.
			 *
			 * Forget what you cached about published forms here, such as
			 * whether any form uses your service.
			 *
			 * @since 1.2.0
			 *
			 * @param string $uid The form's UID.
			 */
			do_action( 'epicforms_form_deleted', $uid );
		} catch ( Throwable $e ) {
			Epicformbuilder_Services_Logger::log( 'An add-on failed after a form was deleted: ' . $e->getMessage(), Epicformbuilder_Services_Logger::LEVEL_ERROR );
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
