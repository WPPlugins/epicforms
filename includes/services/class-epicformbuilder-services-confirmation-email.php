<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/class-epicformbuilder-models-form-traits.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-submission-traits.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-confirmation-email.php';
require_once __DIR__ . '/class-epicformbuilder-services-tags.php';
require_once __DIR__ . '/class-epicformbuilder-services-logger.php';
require_once __DIR__ . '/class-epicformbuilder-services-email-sender.php';
require_once __DIR__ . '/class-epicformbuilder-services-action-log.php';

/**
 * Sends the Confirmation email: an email to the person who filled in the
 * form, at the address they entered in one of its Email fields.
 *
 * Runs once per submission, right after it is stored, for every active
 * Confirmation email action on the form that `epicforms_action_applies`
 * lets through (a form may have several, e.g. one per support topic).
 * Each one's result goes to the action log. A failure in one is recorded,
 * never thrown: it must not reach the visitor or stop another email.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_Confirmation_Email {

	use Epicformbuilder_Form_Extractors_Trait;
	use Epicformbuilder_Submission_Extractors_Trait;

	/**
	 * Service for handling tags in email content.
	 *
	 * @var Epicformbuilder_Services_Tags
	 */
	protected Epicformbuilder_Services_Tags $tags_service;

	/**
	 * Constructor.
	 *
	 * @param Epicformbuilder_Services_Tags $tags_service Service for handling tags in email content.
	 */
	public function __construct( Epicformbuilder_Services_Tags $tags_service ) {
		$this->tags_service = $tags_service;
	}

	/**
	 * Sends every active Confirmation email the form has for this submission,
	 * recording each one's result.
	 *
	 * @param Epicformbuilder_Models_Submission $submission Submission just stored.
	 * @param Epicformbuilder_Models_Form       $form       Form the submission belongs to.
	 *
	 * @return void
	 */
	public function process( Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ): void {
		foreach ( self::extract_actions_by_component( $form, Epicformbuilder_Models_Form_Json_Action::TYPE_CONFIRMATION_EMAIL ) as $action ) {
			if ( $action->active ) {
				Epicformbuilder_Services_Action_Log::run( $action, $submission, $form, [ $this, 'send_action' ] );
			}
		}
	}

	/**
	 * Sends one Confirmation email now, and records the result. Used for
	 * each email of a new submission and by Resend. Never throws.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Confirmation_Email $action     The action.
	 * @param Epicformbuilder_Models_Submission                          $submission The stored submission.
	 * @param Epicformbuilder_Models_Form                                $form       The form whose settings apply.
	 *
	 * @return bool Whether the mail system accepted it.
	 */
	public function send_action( Epicformbuilder_Models_Form_Json_Action_Confirmation_Email $action, Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ): bool {
		return Epicformbuilder_Services_Email_Sender::deliver(
			fn () => $this->prepare( $action, $submission, $form ),
			$action,
			$submission,
			$form
		);
	}

	/**
	 * The wp_mail() arguments of one Confirmation email.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Confirmation_Email $action     The action.
	 * @param Epicformbuilder_Models_Submission                          $submission Submission just stored.
	 * @param Epicformbuilder_Models_Form                                $form       Form the submission belongs to.
	 *
	 * @return array|string The arguments, why the email can't be sent (shown to the site owner; no address),
	 *                      or Email_Sender::NO_RECIPIENT.
	 */
	private function prepare( Epicformbuilder_Models_Form_Json_Action_Confirmation_Email $action, Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ) {
		$field = self::extract_field_by_tag( $form, $action->to );

		if ( null === $field ) {
			return __( 'No Email field on the form has the data tag this email is sent to. Choose the Email field in its settings and publish the form.', 'epicforms' );
		}

		$value = self::extract_by_id( $submission, $field->id );
		$to    = is_string( $value ) ? trim( $value ) : '';

		// An optional Email field left empty is the visitor's choice, not a
		// failure: no notice for it.
		if ( '' === $to ) {
			return Epicformbuilder_Services_Email_Sender::NO_RECIPIENT;
		}

		if ( ! is_email( $to ) ) {
			return __( 'The answer in the Email field it is sent to isn’t a valid email address.', 'epicforms' );
		}

		$subject_source = '' !== trim( $action->subject ) ? $action->subject : __( 'We have received your submission!', 'epicforms' );
		// Field values come back HTML-escaped from the tags service: decode them for a plain-text subject.
		$subject = html_entity_decode(
			wp_strip_all_tags( $this->tags_service->clear( $this->tags_service->apply( $subject_source, $submission, $form ) ), true ),
			ENT_QUOTES | ENT_HTML5,
			'UTF-8'
		);

		$content = $this->tags_service->clear( $this->tags_service->apply( $action->body, $submission, $form ) );
		$content = ( function ( string $content ) {
			return include __DIR__ . '/../views/html/emails/confirmation.php';
		} )( $content );

		$message = ( function ( string $content ) {
			// Sent to the visitor, not the site owner: no "delivered by" footer.
			$show_footer = false;

			return include __DIR__ . '/../views/html/emails/layout.php';
		} )( $content );

		$headers = [ 'Content-Type: text/html; charset=UTF-8' ];

		$reply_to = self::header_email( $action->reply_to );
		if ( null !== $reply_to ) {
			$headers[] = 'Reply-To: ' . $reply_to;
		}

		$from = self::header_email( $action->from );
		if ( null !== $from ) {
			$headers[] = 'From: ' . $from;
		}

		$args = [
			'to'          => $to,
			'subject'     => $subject,
			'message'     => $message,
			'headers'     => $headers,
			'attachments' => [],
		];

		/**
		 * Filters the wp_mail() arguments right before a Confirmation email is sent.
		 *
		 * @since 1.2.0
		 *
		 * @param array                                                      $args       { to: string, subject: string, message: string, headers: string[], attachments: string[] }
		 * @param Epicformbuilder_Models_Form_Json_Action_Confirmation_Email $action     The Confirmation email action.
		 * @param Epicformbuilder_Models_Submission                          $submission The stored submission.
		 * @param Epicformbuilder_Models_Form                                $form       The form.
		 */
		$args = (array) apply_filters( 'epicforms_confirmation_email_mail_args', $args, $action, $submission, $form );

		// Attachments set by the filters above are the list `epicforms_email_attachments` starts from.
		return $args;
	}

	/**
	 * A Reply-To or From value usable as a header: a single real email
	 * address with no line breaks. The raw value is checked, not
	 * sanitize_email()'s output, which rewrites some invalid input (an
	 * embedded space) into something valid.
	 *
	 * @param string $raw Stored value.
	 *
	 * @return string|null The trimmed address, or null when unusable.
	 */
	private static function header_email( string $raw ): ?string {
		if ( '' === $raw || false !== strpbrk( $raw, "\r\n" ) ) {
			return null;
		}

		$raw = trim( $raw );

		return is_email( $raw ) ? $raw : null;
	}

	/**
	 * `epicforms_public_action` callback: the public form renderer needs
	 * nothing of a Confirmation email but its identity, so its addresses and
	 * email copy never reach the visitor's browser.
	 *
	 * @param array $action One action as sent to the public form renderer.
	 *
	 * @return array
	 */
	public static function minimise_for_public( array $action ): array {
		if ( Epicformbuilder_Models_Form_Json_Action::TYPE_CONFIRMATION_EMAIL !== ( $action['component'] ?? null ) ) {
			return $action;
		}

		return array_intersect_key( $action, array_flip( [ 'id', 'component', 'label', 'hook', 'active' ] ) );
	}
}
