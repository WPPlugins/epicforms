<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/class-epicformbuilder-models-form-traits.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-submission-traits.php';
require_once __DIR__ . '/class-epicformbuilder-services-email-sender.php';
require_once __DIR__ . '/class-epicformbuilder-services-email-layout.php';
require_once __DIR__ . '/class-epicformbuilder-services-action-log.php';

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
	 * Sends every active Notification email of the form for a submission,
	 * recording each one's result (a condition that skips one is recorded
	 * as such).
	 *
	 * @param Epicformbuilder_Models_Submission $submission Submission object containing the data to be processed.
	 * @param Epicformbuilder_Models_Form       $form Form object containing the form structure and actions.
	 *
	 * @return void
	 */
	public function process( Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ) {
		foreach ( self::extract_actions_by_component( $form, Epicformbuilder_Models_Form_Json_Action::TYPE_NOTIFICATION ) as $notification ) {
			if ( $notification->active ) {
				Epicformbuilder_Services_Action_Log::run( $notification, $submission, $form, [ $this, 'send_action' ] );
			}
		}
	}

	/**
	 * Sends one Notification email now, and records the result. Used for
	 * each email of a new submission and by Resend.
	 *
	 * @since 1.2.0
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action $notification Notification action to be processed.
	 * @param Epicformbuilder_Models_Submission       $submission   The stored submission.
	 * @param Epicformbuilder_Models_Form             $form         The form whose settings apply.
	 *
	 * @return bool Whether the mail system accepted it.
	 */
	public function send_action( Epicformbuilder_Models_Form_Json_Action $notification, Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ): bool {
		return Epicformbuilder_Services_Email_Sender::deliver(
			fn () => $this->prepare( $notification, $submission, $form ),
			$notification,
			$submission,
			$form
		);
	}

	/**
	 * The wp_mail() arguments of one Notification email.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action $notification Notification action to be processed.
	 * @param Epicformbuilder_Models_Submission       $submission Submission object containing the data to be sent in the email.
	 * @param Epicformbuilder_Models_Form             $form Form object containing the form structure and metadata.
	 *
	 * @return array|string The arguments, or why the email can't be sent.
	 */
	private function prepare( Epicformbuilder_Models_Form_Json_Action $notification, Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ) {
		// No "To", or one that isn't an address: nothing to send.
		if ( '' === trim( (string) ( $notification->to ?? '' ) ) ) {
			return __( 'The notification has no “To” address. Add one in the form’s settings and publish it.', 'epicforms' );
		}

		$to = filter_var( $notification->to, FILTER_VALIDATE_EMAIL );
		if ( false === $to ) {
			return __( 'The notification’s “To” address isn’t a valid email address. Correct it in the form’s settings and publish it.', 'epicforms' );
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

		// Since 1.3.0: a paid entry accepted past the form's entry limit says so;
		// since 1.5.0, one an add-on marked over its own limit says only that.
		if ( null !== $submission->over_limit_utc ) {
			$line    = Epicformbuilder_Services_Spam_Verdict::holds_payment( $submission, $form )
				? __( 'This entry was accepted over the form\'s entry limit because it was already paid.', 'epicforms' )
				: __( 'This entry was accepted over the limit.', 'epicforms' );
			$content = '<p>' . esc_html( $line ) . '</p>' . $content;
		}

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

		$email_message = Epicformbuilder_Services_Email_Layout::render( $content, true );

		$email_headers = array( 'Content-Type: text/html; charset=UTF-8' );

		foreach ( $reply_to_addresses as $reply_to ) {
			$reply_to = filter_var( trim( $reply_to ), FILTER_VALIDATE_EMAIL );
			if ( $reply_to ) {
				$email_headers[] = 'Reply-To: ' . $reply_to;
				break;
			}
		}

		return [
			'to'      => $to,
			'subject' => $subject,
			'message' => $email_message,
			'headers' => $email_headers,
		];
	}
}
