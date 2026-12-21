<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-services-action-log.php';

/**
 * The one place core's form emails reach wp_mail(): the Notification email
 * (Epicformbuilder_Services_Email) and the Confirmation email
 * (Epicformbuilder_Services_Confirmation_Email) both send through deliver().
 *
 * Around each wp_mail() call it lets add-ons attach files
 * (`epicforms_email_attachments`) and tells them when the call is over,
 * sent or not (`epicforms_email_after_send`), so they can delete any
 * temporary file they attached. Each email's result goes to the action
 * log: sent to the mail server, or failed with the reason the mail system
 * gave (captured from `wp_mail_failed` during that one call only), the
 * error thrown, or why the email couldn't be put together.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_Email_Sender {

	/**
	 * What a deliver() `$prepare` returns when there is nobody to send to
	 * and that is nobody's mistake (the visitor left an optional Email
	 * field empty): recorded as `skipped_no_recipient`, not a failure.
	 *
	 * @var string
	 */
	public const NO_RECIPIENT = "\0no_recipient";

	/**
	 * Puts one form email together, sends it and records the result.
	 * Never throws: whatever goes wrong is recorded as a failure.
	 *
	 * @param callable                          $prepare    Returns the wp_mail() arguments (to, subject, message,
	 *                                                      headers, optional attachments), a string: the
	 *                                                      plain-language reason the email can't be sent, or
	 *                                                      NO_RECIPIENT.
	 * @param object                            $action     The form action the email belongs to.
	 * @param Epicformbuilder_Models_Submission $submission The stored submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 *
	 * @return bool Whether the mail system accepted the email.
	 */
	public static function deliver( callable $prepare, $action, Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ): bool {
		try {
			$args = $prepare();
		} catch ( Throwable $e ) {
			$args = Epicformbuilder_Services_Action_Log::error_reason( $e );
		}

		if ( self::NO_RECIPIENT === $args ) {
			Epicformbuilder_Services_Action_Log::record( $submission, $action, Epicformbuilder_Services_Action_Log::STATUS_SKIPPED_NO_RECIPIENT );

			return false;
		}

		if ( ! is_array( $args ) ) {
			self::failed( $action, $submission, is_string( $args ) && '' !== $args ? $args : __( 'The email could not be put together.', 'epicforms' ) );

			return false;
		}

		$mail_error = null;
		$listener   = static function ( $error ) use ( &$mail_error ) {
			if ( is_wp_error( $error ) ) {
				$mail_error = $error;
			}
		};

		$thrown = null;
		$sent   = false;

		add_action( 'wp_mail_failed', $listener );

		try {
			$sent = self::send( $args, $action, $submission, $form );
		} catch ( Throwable $e ) {
			$thrown = $e;
		} finally {
			remove_action( 'wp_mail_failed', $listener );
		}

		if ( $sent ) {
			Epicformbuilder_Services_Action_Log::record( $submission, $action, Epicformbuilder_Services_Action_Log::STATUS_SENT );

			return true;
		}

		self::failed(
			$action,
			$submission,
			null !== $thrown ? Epicformbuilder_Services_Action_Log::error_reason( $thrown ) : self::mail_reason( $mail_error )
		);

		return false;
	}

	/**
	 * The plain-language reason for a wp_mail() call that returned false.
	 *
	 * @param WP_Error|null $error What `wp_mail_failed` passed, if it fired.
	 *
	 * @return string
	 */
	public static function mail_reason( $error ): string {
		$said = is_wp_error( $error ) ? trim( (string) $error->get_error_message() ) : '';

		if ( '' === $said ) {
			return __( 'Your site’s mail system didn’t accept the email and gave no reason. Check your mail or SMTP settings.', 'epicforms' );
		}

		$known = [
			'/smtp connect\(\) failed|could not connect to smtp host|failed to connect to server/i' => __( 'Couldn’t connect to your mail server (SMTP). Check its host, port and encryption settings.', 'epicforms' ),
			'/could not authenticate|authentication failed|\\b535\\b/i'                                => __( 'Your mail server refused the login. Check the SMTP username and password.', 'epicforms' ),
			'/could not instantiate mail function|mail\(\) function/i'                         => __( 'Your server can’t send email with PHP’s mail function. Set up SMTP for your site.', 'epicforms' ),
			'/recipients? failed|recipient address rejected|relay/i'                             => __( 'Your mail server refused the recipient address.', 'epicforms' ),
			'/invalid address|you must provide at least one recipient/i'                         => __( 'The recipient address isn’t a valid email address.', 'epicforms' ),
		];

		foreach ( $known as $pattern => $plain ) {
			if ( preg_match( $pattern, $said ) ) {
				/* translators: 1: what went wrong, in plain words. 2: what the mail system said. */
				return sprintf( __( '%1$s The mail system said: “%2$s”', 'epicforms' ), $plain, $said );
			}
		}

		/* translators: %s: what the mail system said. */
		return sprintf( __( 'Your site’s mail system said: “%s”', 'epicforms' ), $said );
	}

	/**
	 * Records a failure, and logs it when core logging is on.
	 *
	 * @param object                            $action     The form action.
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param string                            $reason     Plain-language reason.
	 *
	 * @return void
	 */
	private static function failed( $action, Epicformbuilder_Models_Submission $submission, string $reason ): void {
		Epicformbuilder_Services_Action_Log::record( $submission, $action, Epicformbuilder_Services_Action_Log::STATUS_FAILED, $reason );

		Epicformbuilder_Services_Logger::error(
			'epicforms_email_not_sent',
			sprintf( 'Email "%1$s" for submission %2$s not sent: %3$s', (string) ( $action->id ?? '' ), $submission->uid, Epicformbuilder_Services_Action_Log::scrub( $reason ) ),
			[
				'action'     => (string) ( $action->id ?? '' ),
				'submission' => $submission->uid,
			]
		);
	}

	/**
	 * Hands one form email to wp_mail().
	 *
	 * @param array                             $args       The wp_mail() arguments: to, subject, message, headers, and optional attachments.
	 * @param object                            $action     The form action the email belongs to.
	 * @param Epicformbuilder_Models_Submission $submission The stored submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 *
	 * @return bool What wp_mail() returned. An exception thrown while sending
	 *              is passed on, after `epicforms_email_after_send` has run.
	 */
	private static function send( array $args, $action, Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ): bool {
		/**
		 * Filters the files attached to one of core's form emails: a
		 * Notification email (action component `Notification`) or a
		 * Confirmation email (action component `Autoresponder`). Runs once
		 * per email, right before wp_mail(), so `$action->id` tells several
		 * emails of the same form apart.
		 *
		 * Return absolute paths of local, readable files. A string key is
		 * the file name the recipient sees. Anything else (URLs, stream
		 * wrappers such as phar://, relative or missing paths) is dropped.
		 * Delete temporary files on `epicforms_email_after_send`.
		 *
		 * @since 1.2.0
		 *
		 * @param array                             $attachments Files to attach. For a Confirmation email this
		 *                                                       starts as whatever `epicforms_confirmation_email_mail_args`
		 *                                                       put in `attachments`; otherwise empty.
		 * @param Epicformbuilder_Models_Submission $submission  The stored submission.
		 * @param object                            $action      The form action the email belongs to.
		 * @param Epicformbuilder_Models_Form       $form        The form.
		 */
		$attachments = self::sanitize_attachments(
			apply_filters( 'epicforms_email_attachments', (array) ( $args['attachments'] ?? [] ), $submission, $action, $form )
		);

		$sent = false;

		try {
			$sent = (bool) wp_mail( $args['to'] ?? '', $args['subject'] ?? '', $args['message'] ?? '', $args['headers'] ?? [], $attachments );

			return $sent;
		} finally {
			/**
			 * Fires after each of core's form emails was handed to wp_mail(),
			 * whether it was sent, wp_mail() returned false, or it threw.
			 * Delete temporary files attached through
			 * `epicforms_email_attachments` here.
			 *
			 * @since 1.2.0
			 *
			 * @param bool                              $sent        What wp_mail() returned (false when it threw).
			 * @param string[]                          $attachments The files that were passed to wp_mail().
			 * @param Epicformbuilder_Models_Submission $submission  The stored submission.
			 * @param object                            $action      The form action the email belongs to.
			 * @param Epicformbuilder_Models_Form       $form        The form.
			 */
			do_action( 'epicforms_email_after_send', $sent, $attachments, $submission, $action, $form );
		}
	}

	/**
	 * Keeps only entries wp_mail() can safely attach: absolute paths of
	 * existing, readable local files. String keys (the file name shown to
	 * the recipient) are kept; other keys are renumbered.
	 *
	 * @param mixed $attachments Filtered list.
	 *
	 * @return string[]
	 */
	public static function sanitize_attachments( $attachments ): array {
		$clean = [];

		foreach ( (array) $attachments as $name => $path ) {
			if ( ! self::is_local_file( $path ) ) {
				continue;
			}

			$name = is_string( $name ) ? sanitize_file_name( $name ) : '';

			// No usable name, or one already taken: attach under the file's own name.
			if ( '' === $name || is_numeric( $name ) || isset( $clean[ $name ] ) ) {
				$clean[] = $path;
			} else {
				$clean[ $name ] = $path;
			}
		}

		return $clean;
	}

	/**
	 * Whether a value is the absolute path of a readable regular file on
	 * this server. Anything with a scheme (http:, data:, phar://...) is
	 * refused before the file system is touched, so no stream wrapper runs.
	 * A single-letter "scheme" is a Windows drive (C:\) and is allowed.
	 *
	 * @param mixed $path Candidate.
	 *
	 * @return bool
	 */
	private static function is_local_file( $path ): bool {
		if ( ! is_string( $path ) || '' === $path || false !== strpos( $path, "\0" ) ) {
			return false;
		}

		if ( false !== strpos( $path, '://' ) || preg_match( '/^[a-z][a-z0-9+.\-]+:/i', $path ) ) {
			return false;
		}

		return path_is_absolute( $path ) && is_file( $path ) && is_readable( $path );
	}
}
