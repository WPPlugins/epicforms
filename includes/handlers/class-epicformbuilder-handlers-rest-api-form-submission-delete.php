<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';

/* Submissions Repository. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-spam-folder.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-files.php';

class Epicformbuilder_Handlers_REST_API_Form_Submission_Delete implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$submission = $request->get_param( 'submission' ) ?? '';

			$form_factory           = new Epicformbuilder_Factories_Form();
			$submission_factory     = new Epicformbuilder_Factories_Submission();
			$submissions_repository = new Epicformbuilder_Repositories_Submissions( $form_factory, $submission_factory );

			// A spam entry is deleted for good, files first, through the same
			// path as Delete all spam and the retention purge. An inbox entry
			// keeps the soft delete it has always had.
			$found = $submissions_repository->get( $submission );

			if ( $found['submission'] instanceof Epicformbuilder_Models_Submission && $found['submission']->is_spam() ) {
				$removed = Epicformbuilder_Services_Spam_Folder::remove( $submission, rest_sanitize_boolean( $request->get_param( 'force' ) ?? false ) );

				if ( is_wp_error( $removed ) ) {
					return $removed;
				}

				return new WP_REST_Response(
					[
						'result'    => $removed['removed'],
						'filesKept' => $removed['kept'],
					]
				);
			}

			// Since 1.2.0 an inbox entry's uploaded files go with it (the row
			// itself stays soft-deleted, as before).
			$kept = [];

			if ( $found['submission'] instanceof Epicformbuilder_Models_Submission ) {
				foreach ( Epicformbuilder_Services_Files::delete_submission_files( $found['submission'], $found['form'] ) as $names ) {
					$kept = array_merge( $kept, $names );
				}
			}

			$output = $submissions_repository->delete( $submission );

			if ( $output && $found['submission'] instanceof Epicformbuilder_Models_Submission ) {
				Epicformbuilder_Services_Spam_Folder::announce_deleted( $found['submission'], $found['form'] );
			}

			return new WP_REST_Response(
				[
					'result'    => $output,
					'filesKept' => array_values( array_unique( $kept ) ),
				]
			);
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
