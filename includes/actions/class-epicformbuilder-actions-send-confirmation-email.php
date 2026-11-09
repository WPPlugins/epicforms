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
require_once __DIR__ . '/../services/class-epicformbuilder-services-confirmation-email.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-tags.php';

/**
 * Sends the form's Confirmation emails to the person who submitted it.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Actions_Send_Confirmation_Email implements Epicformbuilder_Action {

	/**
	 * Main action method.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 *
	 * @return void
	 */
	public function do( $submission, $form ) {
		( new Epicformbuilder_Services_Confirmation_Email( new Epicformbuilder_Services_Tags() ) )->process( $submission, $form );
	}
}
