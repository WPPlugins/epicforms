<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * @package Epicformbuilder/Actions
 */

require_once __DIR__ . '/../services/class-epicformbuilder-services-email.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-tags.php';

/**
 * Class responsible for handling form submission notification to the owner.
 */
class Epicformbuilder_Actions_Send_Owner_Notification_Email implements Epicformbuilder_Action {

	/**
	 * Main action method.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 *
	 * @return void
	 */
	public function do( $submission, $form ) {
		$tags_service = new Epicformbuilder_Services_Tags();
		$email_service = new Epicformbuilder_Services_Email( $tags_service );

		$email_service->process( $submission, $form );
	}
}
