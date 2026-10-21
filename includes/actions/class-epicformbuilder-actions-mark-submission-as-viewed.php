<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * WordPress Action.
 *
 * @package epicformbuilder/actions
 */

require_once __DIR__ . '/../class-epicformbuilder-action.php';

/**
 * WordPress Action.
 *
 * Mark submission as viewed.
 */
class Epicformbuilder_Actions_Mark_Submission_As_Viewed implements Epicformbuilder_Action {

	/**
	 * Main action method.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 *
	 * @return void
	 */
	public function do( Epicformbuilder_Models_Submission $submission ) {
		$submission_factory     = new Epicformbuilder_Factories_Submission();
		$form_factory           = new Epicformbuilder_Factories_Form();
		$submissions_repository = new Epicformbuilder_Repositories_Submissions( $form_factory, $submission_factory );

		// Mark submission as viewed.
		$submissions_repository->view( $submission->uid );
	}
}
