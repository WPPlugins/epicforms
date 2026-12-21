<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-logger.php';

/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';

/* Factories. */
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';


class Epicformbuilder_Handlers_REST_API_Form_Change_Name implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$uid         = $request->get_param( 'form' ) ?? '';
			$name        = $request->get_param( 'title' ) ?? '';
			$description = $request->get_param( 'description' ) ?? '';

			$form_factory          = new Epicformbuilder_Factories_Form();
			$form_repository       = new Epicformbuilder_Repositories_Forms( $form_factory );
			$form_draft_repository = new Epicformbuilder_Repositories_Form_Drafts( $form_factory );

			$form       = $form_repository->get( $uid );
			$draft_form = $form_draft_repository->get( $uid );

			if ( Epicformbuilder_Models_No_Form::class === get_class( $draft_form ) ) {
				return new WP_Error(
					'epicforms_rest_api_failure',
					'Form not found',
					[ 'status' => 404 ]
				);
			}

			$is_published = Epicformbuilder_Models_Form::class === get_class( $form );
			// The title site visitors and add-ons' caches know: the published one, else the draft's.
			$old_title = (string) ( ( $is_published ? $form->json->title : $draft_form->json->title ) ?? '' );
			$titles    = [ (string) ( $draft_form->json->title ?? '' ) ];
			if ( $is_published ) {
				$titles[] = (string) ( $form->json->title ?? '' );
			}
			$renamed = is_string( $name ) && [] !== array_diff( $titles, [ $name ] );

			$draft_form->json->title       = $name;
			$draft_form->json->description = $description;
			$draft_saved                   = $form_draft_repository->upsert( $draft_form );

			$form_saved = true;
			if ( $is_published ) {
				$form->json->title       = $name;
				$form->json->description = $description;
				$form_saved              = $form_repository->upsert( $form );
			}

			if ( $renamed && $draft_saved && $form_saved ) {
				self::announce( $uid, $name, $old_title );
			}

			return new WP_REST_Response( [ 'result' => $draft_saved && $form_saved ] );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * Tells add-ons the form's title changed; a listener's error is logged,
	 * never undoing the rename.
	 *
	 * @param string $uid       The form's UID.
	 * @param string $new_title The title it has now.
	 * @param string $old_title The title it had (the published one, else the draft's).
	 *
	 * @return void
	 */
	private static function announce( string $uid, string $new_title, string $old_title ): void {
		try {
			/**
			 * Fires after a form is renamed from the dashboard (its draft and,
			 * when published, its published version). Publishing a changed
			 * title fires `epicforms_form_published` instead.
			 *
			 * Refresh what you cached about the form's title here.
			 *
			 * @since 1.7.0
			 *
			 * @param string $uid       The form's UID.
			 * @param string $new_title The title it has now.
			 * @param string $old_title The title it had: the published one, else the draft's.
			 */
			do_action( 'epicforms_form_renamed', $uid, $new_title, $old_title );
		} catch ( Throwable $e ) {
			Epicformbuilder_Services_Logger::log( 'An add-on failed after a form was renamed: ' . $e->getMessage(), Epicformbuilder_Services_Logger::LEVEL_ERROR );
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
