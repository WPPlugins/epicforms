<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/class-epicformbuilder-models-form-traits.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-submission-traits.php';

/**
 * Service class for handling email notifications.
 */
class Epicformbuilder_Services_Email {

	// Both traits hold only stateless static helpers, but PHP 8.1+ deprecates
	// calling a trait method through the trait's own name (Trait::method()) —
	// it must go through a class that `use`s it instead.
	use Epicformbuilder_Form_Extractors_Trait;
	use Epicformbuilder_Submission_Extractors_Trait;

	/**
	 * Default subject for email notifications.
	 *
	 * @var string
	 */
	public const SUBJECT = 'New Submission has arrived!';

	/**
	 * Service for handling tags in email content.
	 *
	 * @var Epicformbuilder_Services_Tags
	 */
	protected Epicformbuilder_Services_Tags $tags_service;

	/**
	 * Constructor for the Epicformbuilder_Services_Email class.
	 *
	 * @param Epicformbuilder_Services_Tags $tags_service Service for handling tags in email content.
	 */
	public function __construct( Epicformbuilder_Services_Tags $tags_service ) {
		$this->tags_service = $tags_service;
	}


	/**
	 * Processes email notifications for a given submission and form.
	 *
	 * @param Epicformbuilder_Models_Submission $submission Submission object containing the data to be processed.
	 * @param Epicformbuilder_Models_Form       $form Form object containing the form structure and actions.
	 *
	 * @return void
	 */
	public function process( Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ) {

		$notifications = self::extract_actions_by_component( $form, Epicformbuilder_Models_Form_Json_Action::TYPE_NOTIFICATION );

		array_map(
			fn ( Epicformbuilder_Models_Form_Json_Action $notification ) => $this->send_email(
				$notification,
				$submission,
				$form
			),
			array_filter(
				$notifications,
				/**
				 * Filters whether a form action runs for this submission. Core's
				 * notification email asks before sending; add-on actions should ask
				 * too. An add-on (e.g. conditional rules) returns false to skip it.
				 *
				 * @since 1.1.0
				 *
				 * @param bool                              $applies    Whether the action runs. Default true.
				 * @param object                            $action     The form action.
				 * @param Epicformbuilder_Models_Submission $submission The stored submission.
				 * @param Epicformbuilder_Models_Form       $form       The form.
				 */
				fn ( $notification ) => $notification->active && (bool) apply_filters( 'epicforms_action_applies', true, $notification, $submission, $form )
			)
		);
	}

	/**
	 * Sends an email notification based on the provided action and submission data.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action $notification Notification action to be processed.
	 * @param Epicformbuilder_Models_Submission       $submission Submission object containing the data to be sent in the email.
	 * @param Epicformbuilder_Models_Form             $form Form object containing the form structure and metadata.
	 *
	 * @return bool|mixed
	 * @throws Exception If there is an error during email sending.
	 */
	private function send_email( Epicformbuilder_Models_Form_Json_Action $notification, Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ) {
		try {

			$to = filter_var( $notification->to ? $notification->to : $notification->email, FILTER_VALIDATE_EMAIL );
			if ( false === $to ) {
				throw new Exception( "Email address $to did not pass email validation for the #{$submission->submission->uid} submission" );
			}

			$reply_to_addresses = array_filter(
				array_map(
					fn ( Epicformbuilder_Models_Form_Json_Field $field ) => self::extract_by_id( $submission, $field->id ),
					self::extract_fields_by_component( $form, Epicformbuilder_Models_Form_Json_Field::TYPE_EMAIL )
				)
			);

			$subject = ! empty( $notification->subject ) ? $notification->subject : self::SUBJECT;

			/* there is no mistake, $content is an implicit variable for the included files */
			$content = $this->tags_service->apply( $notification->body, $submission, $form );
			$content = $this->tags_service->clear( $content );

			$content = ( function ( string $content, Epicformbuilder_Models_Form $form, Epicformbuilder_Models_Submission $submission ) {
				$title = $form->json->title;
				$date  = $submission->created_utc->setTimezone( new \DateTimeZone( wp_timezone_string() ) )->format( 'd M, Y H:i' );

				$submission_link = sprintf(
					'%s/wp-admin/admin.php?page=epicforms#/response/%s?from=/form/%s/responses',
					site_url(),
					$submission->uid,
					$form->json->id
				);

				return include __DIR__ . '/../views/html/emails/notification.php';
			} )( $content, $form, $submission );

			$email_message = include __DIR__ . '/../views/html/emails/layout.php';

			$email_headers = array( 'Content-Type: text/html; charset=UTF-8' );

			foreach ( $reply_to_addresses as $reply_to ) {
				$reply_to = filter_var( trim( $reply_to ), FILTER_VALIDATE_EMAIL );
				if ( $reply_to ) {
					$email_headers[] = 'Reply-To: ' . $reply_to;
					break;
				}
			}

			return wp_mail( $to, $subject, $email_message, $email_headers );

		} catch ( Exception $e ) {
			return false;
		}
	}
}
