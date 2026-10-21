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
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-statistics.php';
require_once __DIR__ . '/../repositories/conditions/class-epicformbuilder-repositories-conditions-form-between-dates.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-submission.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-form.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-statistics.php';

/**
 * WordPress Action.
 *
 * Update form statistics on submission.
 */
class Epicformbuilder_Actions_Update_Form_Statistics_On_Submission implements Epicformbuilder_Action {

	/**
	 * Main action method.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 *
	 * @return void
	 */
	public function do( $submission, $form ) {

		$submission_new = clone $submission;

		$statistics_repository = new Epicformbuilder_Repositories_Statistics();
		$today                 = new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
		$condition             = new Epicformbuilder_Repositories_Conditions_Form_Between_Dates( [ $submission->form_uid ], $today, $today );

		$today_statistics              = $statistics_repository->all( $condition )[0] ?? new Epicformbuilder_Models_Statistics();
		$today_statistics->form_uid    = $submission->form_uid;
		$today_statistics->created_utc = $today;
		$today_statistics->process( $submission_new, $form );

		$statistics_repository->upsert( $today_statistics );
	}
}
