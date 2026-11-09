<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * WordPress Action.
 *
 * @package Epicformbuilder/Actions
 */

require_once __DIR__ . '/../class-epicformbuilder-action.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-alerts.php';

/**
 * Sends the form's Telegram, Slack and Discord alerts for a new entry.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Actions_Send_Alerts implements Epicformbuilder_Action {

	/**
	 * Main action method.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 *
	 * @return void
	 */
	public function do( $submission, $form ) {
		Epicformbuilder_Services_Alerts::process( $submission, $form );
	}
}
