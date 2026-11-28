<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-action-log.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-submission.php';
require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-action.php';
require_once __DIR__ . '/class-epicformbuilder-services-action-alert.php';
require_once __DIR__ . '/class-epicformbuilder-services-spam-verdict.php';
require_once __DIR__ . '/class-epicformbuilder-services-logger.php';

/**
 * What happened to each form action of each submission.
 *
 * Every Notification and Confirmation email, and every Telegram, Slack and
 * Discord alert, records its result here: handed
 * to the mail server (`sent`), `failed` with a plain-language reason, or not
 * sent because a condition skipped it (`skipped_condition`), the
 * submission went to spam (`skipped_spam`) or the visitor left the
 * optional Email field it goes to empty (`skipped_no_recipient`). An add-on
 * that decides not to send, for a reason that is nobody's mistake, records
 * `skipped` with that reason (since 1.4.0). Any row may carry a reason,
 * a short note on a `sent` one. Add-on actions (webhooks,
 * messaging alerts) report into the same log through the
 * `epicforms_action_result` action and register a channel through the
 * `epicforms_action_channels` filter, which makes their rows resendable.
 *
 * One row per submission and action holds the latest result. No recipient
 * addresses are stored, and addresses and link paths are scrubbed from
 * reasons. Rows go with their submission, and with the plugin's data on
 * uninstall.
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Action_Log {

	/**
	 * Handed over: an email accepted by the site's mail system, a request
	 * accepted by the service it went to. Never "delivered".
	 */
	public const STATUS_SENT = 'sent';

	/**
	 * Not handed over; the reason says why.
	 */
	public const STATUS_FAILED = 'failed';

	/**
	 * Skipped because `epicforms_action_applies` said no (a condition).
	 */
	public const STATUS_SKIPPED_CONDITION = 'skipped_condition';

	/**
	 * Skipped because the submission went to the spam folder.
	 */
	public const STATUS_SKIPPED_SPAM = 'skipped_spam';

	/**
	 * Skipped because there was nobody to send to and that is nobody's
	 * mistake: the visitor left an optional Email field empty.
	 */
	public const STATUS_SKIPPED_NO_RECIPIENT = 'skipped_no_recipient';

	/**
	 * Not sent because an add-on decided not to, for a reason that is
	 * nobody's mistake. The row's reason says why. Raises no alert.
	 *
	 * @since 1.4.0
	 */
	public const STATUS_SKIPPED = 'skipped';

	/**
	 * Every status a row can have.
	 *
	 * @var string[]
	 */
	public const STATUSES = [
		self::STATUS_SENT,
		self::STATUS_FAILED,
		self::STATUS_SKIPPED_CONDITION,
		self::STATUS_SKIPPED_SPAM,
		self::STATUS_SKIPPED_NO_RECIPIENT,
		self::STATUS_SKIPPED,
	];

	/**
	 * Core's email components, whose `sent` means "sent to your mail server".
	 *
	 * @var string[]
	 */
	public const EMAIL_COMPONENTS = [
		Epicformbuilder_Models_Form_Json_Action::TYPE_NOTIFICATION,
		Epicformbuilder_Models_Form_Json_Action::TYPE_CONFIRMATION_EMAIL,
	];

	/**
	 * Records the latest result of one action for one submission.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param object                            $action     The form action (needs `id` and `component`).
	 * @param string                            $status     One of the STATUS_* constants.
	 * @param string                            $reason     Why it failed or was skipped, or a note on a sent one, in plain language. Scrubbed here.
	 *
	 * @return bool Whether a row was written.
	 */
	public static function record( $submission, $action, string $status, string $reason = '' ): bool {
		if ( ! $submission instanceof Epicformbuilder_Models_Submission ) {
			return false;
		}

		$action_id = is_object( $action ) ? (string) ( $action->id ?? '' ) : '';
		$component = is_object( $action ) ? (string) ( $action->component ?? '' ) : '';

		if ( '' === $action_id || '' === (string) $submission->uid || ! in_array( $status, self::STATUSES, true ) ) {
			return false;
		}

		if ( ! Epicformbuilder_Repositories_Action_Log::table_exists() ) {
			return false;
		}

		$reason   = self::scrub( $reason );
		$log      = new Epicformbuilder_Repositories_Action_Log();
		$previous = $log->find( $submission->uid, $action_id );
		$attempts = in_array( $status, [ self::STATUS_SENT, self::STATUS_FAILED ], true ) ? 1 : 0;

		if ( ! $log->upsert( $submission->uid, $action_id, $component, $status, $reason, $attempts ) ) {
			return false;
		}

		Epicformbuilder_Services_Action_Alert::note(
			null === $previous ? '' : $previous['status'],
			$status,
			[
				'submission' => (string) $submission->uid,
				'form'       => (string) $submission->form_uid,
				'action'     => $action_id,
				'email'      => in_array( $component, self::EMAIL_COMPONENTS, true ),
				'reason'     => $reason,
			]
		);

		return true;
	}

	/**
	 * `epicforms_action_result` callback: an add-on reports what happened
	 * to one of its actions for a submission.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param object                            $action     The form action.
	 * @param string                            $status     `sent`, `failed`, `skipped`, `skipped_condition` or `skipped_spam`.
	 * @param string                            $reason     Why it failed or was skipped, or a note on a sent one, in plain language. No secrets.
	 *
	 * @return void
	 */
	public static function report( $submission, $action, $status = '', $reason = '' ): void {
		try {
			self::record( $submission, $action, (string) $status, (string) $reason );
		} catch ( Throwable $e ) {
			Epicformbuilder_Services_Logger::log( 'epicforms_action_result could not be recorded: ' . $e->getMessage(), Epicformbuilder_Services_Logger::LEVEL_ERROR );
		}
	}

	/**
	 * Whether a form action runs for this submission.
	 *
	 * @param object                            $action     The form action.
	 * @param Epicformbuilder_Models_Submission $submission The stored submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 *
	 * @return bool
	 */
	public static function applies( $action, $submission, $form ): bool {
		/**
		 * Filters whether a form action runs for this submission. Core's
		 * Notification and Confirmation emails ask before sending; add-on
		 * actions should ask too. An add-on (e.g. conditional rules)
		 * returns false to skip it.
		 *
		 * @since 1.1.0
		 *
		 * @param bool                              $applies    Whether the action runs. Default true.
		 * @param object                            $action     The form action.
		 * @param Epicformbuilder_Models_Submission $submission The stored submission.
		 * @param Epicformbuilder_Models_Form       $form       The form.
		 */
		return (bool) apply_filters( 'epicforms_action_applies', true, $action, $submission, $form );
	}

	/**
	 * Runs one active action: records `skipped_condition` when
	 * `epicforms_action_applies` says no, otherwise calls `$send`, which
	 * records its own result. A `$send` that throws is recorded as failed.
	 *
	 * @param object                            $action     The form action.
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 * @param callable                          $send       function( $action, $submission, $form ).
	 *
	 * @return void
	 */
	public static function run( $action, $submission, $form, callable $send ): void {
		if ( ! self::applies( $action, $submission, $form ) ) {
			self::record( $submission, $action, self::STATUS_SKIPPED_CONDITION );

			return;
		}

		try {
			$send( $action, $submission, $form );
		} catch ( Throwable $e ) {
			self::record( $submission, $action, self::STATUS_FAILED, self::error_reason( $e ) );
		}
	}

	/**
	 * The plain-language reason for an unexpected error.
	 *
	 * @param Throwable $e The error.
	 *
	 * @return string
	 */
	public static function error_reason( Throwable $e ): string {
		/* translators: %s: the error message. */
		return sprintf( __( 'Sending stopped with an error: %s', 'epicforms' ), $e->getMessage() );
	}

	/**
	 * The form action components that report into this log, each with the
	 * function that sends one of its actions again.
	 *
	 * @return array<string, callable>
	 */
	public static function channels(): array {
		$channels = [
			Epicformbuilder_Models_Form_Json_Action::TYPE_NOTIFICATION       => static function ( $action, $submission, $form ) {
				require_once __DIR__ . '/class-epicformbuilder-services-email.php';
				require_once __DIR__ . '/class-epicformbuilder-services-tags.php';

				( new Epicformbuilder_Services_Email( new Epicformbuilder_Services_Tags() ) )->send_action( $action, $submission, $form );
			},
			Epicformbuilder_Models_Form_Json_Action::TYPE_CONFIRMATION_EMAIL => static function ( $action, $submission, $form ) {
				require_once __DIR__ . '/class-epicformbuilder-services-confirmation-email.php';
				require_once __DIR__ . '/class-epicformbuilder-services-tags.php';

				( new Epicformbuilder_Services_Confirmation_Email( new Epicformbuilder_Services_Tags() ) )->send_action( $action, $submission, $form );
			},
		];

		// The Telegram, Slack and Discord alerts.
		require_once __DIR__ . '/class-epicformbuilder-services-alerts.php';

		$channels += Epicformbuilder_Services_Alerts::channels();

		/**
		 * Filters the form action components whose results appear in each
		 * submission's status list, by component, with the function that
		 * sends one action again when the site owner clicks Resend.
		 *
		 * An add-on registers its own component here and reports each result
		 * through `epicforms_action_result`. Core then also records
		 * `skipped_spam` for its active actions when a submission goes to
		 * spam, and asks `epicforms_action_applies` before a resend (a "no"
		 * is recorded as `skipped_condition`).
		 *
		 * The function sends that one action, right now, with the latest
		 * published form, and reports the result through
		 * `epicforms_action_result` itself. Anything it throws is recorded
		 * as a failure.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, callable> $channels Component => function( object $action, Epicformbuilder_Models_Submission $submission, Epicformbuilder_Models_Form $form ): void.
		 */
		$channels = apply_filters( 'epicforms_action_channels', $channels );

		return array_filter( is_array( $channels ) ? $channels : [], 'is_callable' );
	}

	/**
	 * `epicforms_submission_marked_spam` callback: a submission that arrived
	 * as suspected spam sends nothing, so each active action of a channel
	 * gets a "marked as spam" row. Not spam later replaces these rows when
	 * it sends. An entry marked as spam by hand (`manual`) already had its
	 * actions run, so its rows stay.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 * @param string                            $reason     Why it is spam.
	 *
	 * @return void
	 */
	public static function record_spam( $submission, $form, $reason = '' ): void {
		if ( Epicformbuilder_Services_Spam_Verdict::REASON_MANUAL === $reason || ! isset( $form->json->actions ) ) {
			return;
		}

		$channels = self::channels();

		foreach ( (array) $form->json->actions as $action ) {
			if ( is_object( $action ) && ! empty( $action->active ) && isset( $channels[ (string) ( $action->component ?? '' ) ] ) ) {
				self::record( $submission, $action, self::STATUS_SKIPPED_SPAM );
			}
		}
	}

	/**
	 * Sends one action of an entry again, with the latest published form's
	 * settings applied to the stored answers.
	 *
	 * @param string $uid       Submission UID.
	 * @param string $action_id Form action id.
	 *
	 * @return array|WP_Error The entry's status list, as describe() returns it.
	 * @throws Exception If a stored date cannot be parsed.
	 */
	public static function resend( string $uid, string $action_id ) {
		$found      = self::submissions()->get( $uid );
		$submission = $found['submission'];

		if ( $submission instanceof Epicformbuilder_Models_No_Submission ) {
			return new WP_Error( 'epicforms_submission_not_found', __( 'This entry no longer exists.', 'epicforms' ), [ 'status' => 404 ] );
		}

		// A locked entry's answers stay on the server, emails included.
		if ( Epicformbuilder_Services_Submission_Lock::is_locked( $submission ) ) {
			return Epicformbuilder_Services_Submission_Lock::refusal();
		}

		if ( ! Epicformbuilder_Repositories_Action_Log::table_exists() ) {
			return new WP_Error(
				'epicforms_action_log_unavailable',
				__( 'Email status is not ready yet. Reload the page to finish updating Epic Forms, then try again.', 'epicforms' ),
				[ 'status' => 503 ]
			);
		}

		$form   = self::latest_form( $submission );
		$action = null === $form ? null : self::find_action( $form, $action_id );
		$error  = self::blocked( $submission, $form ) ?? self::unsendable( $action );

		if ( null !== $error ) {
			return $error;
		}

		self::run( $action, $submission, $form, self::channels()[ $action->component ] );

		return self::describe( $submission ) ?? [
			'rows'    => [],
			'blocked' => null,
		];
	}

	/**
	 * The status list of an entry for the dashboard, or null when nothing was
	 * recorded for it (entries from before this release, forms without
	 * emails).
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 *
	 * @return array|null {
	 *     @type array[]     $rows    One per action: actionId, component, name, detail, email, status, reason,
	 *                                attempts, utc, removed, active, canResend.
	 *     @type string|null $blocked Why nothing can be resent for this entry, or null.
	 * }
	 */
	public static function describe( $submission ): ?array {
		if ( ! $submission instanceof Epicformbuilder_Models_Submission ) {
			return null;
		}

		$rows = ( new Epicformbuilder_Repositories_Action_Log() )->for_submission( $submission->uid );

		if ( [] === $rows ) {
			return null;
		}

		$form     = self::latest_form( $submission );
		$blocked  = self::blocked( $submission, $form );
		$channels = self::channels();
		$order    = [];
		$actions  = [];

		foreach ( null === $form ? [] : (array) $form->json->actions as $position => $action ) {
			if ( is_object( $action ) && isset( $action->id ) ) {
				$actions[ (string) $action->id ] = $action;
				$order[ (string) $action->id ]   = $position;
			}
		}

		$list = [];

		foreach ( $rows as $row ) {
			$action = $actions[ $row['action_id'] ] ?? null;
			$email  = in_array( $row['component'], self::EMAIL_COMPONENTS, true );
			$active = null !== $action && ! empty( $action->active );

			$list[] = [
				'actionId'  => $row['action_id'],
				'component' => $row['component'],
				'name'      => self::name( $row['component'], $action ),
				'detail'    => null === $action ? '' : self::detail( $action ),
				'email'     => $email,
				'status'    => $row['status'],
				'reason'    => $row['reason'],
				'attempts'  => $row['attempts'],
				'utc'       => (int) strtotime( $row['last_attempt_utc'] . ' UTC' ),
				'removed'   => null === $action,
				'active'    => $active,
				'canResend' => null === $blocked && $active && isset( $channels[ $row['component'] ] ),
			];
		}

		// The form's own order; removed actions last.
		usort(
			$list,
			static function ( array $a, array $b ) use ( $order ): int {
				return [ $order[ $a['actionId'] ] ?? PHP_INT_MAX, $a['utc'] ] <=> [ $order[ $b['actionId'] ] ?? PHP_INT_MAX, $b['utc'] ];
			}
		);

		return [
			'rows'    => $list,
			'blocked' => null === $blocked ? null : $blocked->get_error_message(),
		];
	}

	/**
	 * Removes an entry's rows, and its failures from the notice. Called when
	 * the entry is deleted.
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return void
	 */
	public static function forget( string $uid ): void {
		( new Epicformbuilder_Repositories_Action_Log() )->delete_for_submission( $uid );
		Epicformbuilder_Services_Action_Alert::forget_submission( $uid );
	}

	/**
	 * A reason fit to store and show: plain text, no email addresses, links
	 * cut down to their site (a webhook's path or a bot token never stays),
	 * one line, at most 500 characters.
	 *
	 * @param string $reason Raw reason.
	 *
	 * @return string
	 */
	public static function scrub( string $reason ): string {
		// Links first: a URL can hold an address (user:pass@host) or a secret path.
		$reason = (string) preg_replace_callback(
			'~\b[a-z][a-z0-9+.\-]*://[^\s"\'<>]+~i',
			static function ( array $m ): string {
				$host = wp_parse_url( $m[0], PHP_URL_HOST );

				return is_string( $host ) && '' !== $host ? strtolower( $host ) : __( '[link]', 'epicforms' );
			},
			$reason
		);

		// Then addresses, with any angle brackets, before tags are stripped
		// (which would read <ada@example.com> as a tag).
		$reason = (string) preg_replace( '/<?[^\s<>"\'(),;:\[\]@]+@[^\s<>"\'(),;:\[\]@]+>?/u', __( '[email address]', 'epicforms' ), $reason );
		$reason = wp_strip_all_tags( $reason, true );
		$reason = trim( (string) preg_replace( '/\s+/u', ' ', $reason ) );

		return mb_substr( $reason, 0, Epicformbuilder_Repositories_Action_Log::REASON_MAX );
	}

	/**
	 * Why nothing can be resent for this entry, or null.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form|null  $form       Its latest published form, or null when deleted.
	 *
	 * @return WP_Error|null
	 */
	private static function blocked( $submission, $form ): ?WP_Error {
		if ( $submission->is_spam() ) {
			return new WP_Error(
				'epicforms_resend_spam',
				__( 'This entry is in the spam folder. Choose Not spam to send its emails.', 'epicforms' ),
				[ 'status' => 409 ]
			);
		}

		if ( null === $form ) {
			return new WP_Error(
				'epicforms_resend_form_deleted',
				__( 'This entry’s form has been deleted, so nothing can be sent again.', 'epicforms' ),
				[ 'status' => 409 ]
			);
		}

		return null;
	}

	/**
	 * Why this action can't be resent, or null.
	 *
	 * @param object|null $action The action in the latest form, or null when removed.
	 *
	 * @return WP_Error|null
	 */
	private static function unsendable( $action ): ?WP_Error {
		if ( null === $action ) {
			return new WP_Error(
				'epicforms_resend_removed',
				__( 'This has been removed from the form, so it can’t be sent again.', 'epicforms' ),
				[ 'status' => 409 ]
			);
		}

		if ( ! isset( self::channels()[ (string) $action->component ] ) ) {
			return new WP_Error( 'epicforms_resend_unsupported', __( 'This can’t be sent again.', 'epicforms' ), [ 'status' => 409 ] );
		}

		if ( empty( $action->active ) ) {
			return new WP_Error(
				'epicforms_resend_inactive',
				__( 'This is switched off in the form. Switch it on and publish the form, then try again.', 'epicforms' ),
				[ 'status' => 409 ]
			);
		}

		return null;
	}

	/**
	 * The latest published version of the entry's form, or null when the
	 * form is gone or deleted.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 *
	 * @return Epicformbuilder_Models_Form|null
	 */
	private static function latest_form( $submission ): ?Epicformbuilder_Models_Form {
		$form = ( new Epicformbuilder_Repositories_Forms( new Epicformbuilder_Factories_Form() ) )->get( (string) $submission->form_uid );

		if ( ! $form instanceof Epicformbuilder_Models_Form || ! empty( $form->is_deleted ) ) {
			return null;
		}

		return $form;
	}

	/**
	 * An action of a form by id.
	 *
	 * @param Epicformbuilder_Models_Form $form      The form.
	 * @param string                      $action_id Action id.
	 *
	 * @return object|null
	 */
	private static function find_action( $form, string $action_id ) {
		foreach ( (array) ( $form->json->actions ?? [] ) as $action ) {
			if ( is_object( $action ) && (string) ( $action->id ?? '' ) === $action_id ) {
				return $action;
			}
		}

		return null;
	}

	/**
	 * What the dashboard calls a row.
	 *
	 * @param string      $component Stored component.
	 * @param object|null $action    The action in the latest form, or null when removed.
	 *
	 * @return string
	 */
	private static function name( string $component, $action ): string {
		$email = in_array( $component, self::EMAIL_COMPONENTS, true );

		if ( null === $action ) {
			return $email ? __( 'Removed email', 'epicforms' ) : __( 'Removed action', 'epicforms' );
		}

		if ( Epicformbuilder_Models_Form_Json_Action::TYPE_NOTIFICATION === $component ) {
			return __( 'Notification email', 'epicforms' );
		}

		if ( Epicformbuilder_Models_Form_Json_Action::TYPE_CONFIRMATION_EMAIL === $component ) {
			return __( 'Confirmation email', 'epicforms' );
		}

		$label = trim( (string) ( $action->label ?? '' ) );

		return '' !== $label ? $label : $component;
	}

	/**
	 * Which one it is, when a form has several: who a core email goes to,
	 * from the latest form's settings (never from the log).
	 *
	 * @param object $action The action in the latest form.
	 *
	 * @return string
	 */
	private static function detail( $action ): string {
		$to = trim( (string) ( $action->to ?? '' ) );

		if ( '' === $to ) {
			return '';
		}

		if ( Epicformbuilder_Models_Form_Json_Action::TYPE_NOTIFICATION === $action->component ) {
			/* translators: %s: the address or addresses in the form's "To" setting. */
			return sprintf( __( 'to %s', 'epicforms' ), $to );
		}

		if ( Epicformbuilder_Models_Form_Json_Action::TYPE_CONFIRMATION_EMAIL === $action->component ) {
			/* translators: %s: data tag of the Email field the email is sent to. */
			return sprintf( __( 'to the #%s field', 'epicforms' ), $to );
		}

		return '';
	}

	/**
	 * The submissions repository.
	 *
	 * @return Epicformbuilder_Repositories_Submissions
	 */
	private static function submissions(): Epicformbuilder_Repositories_Submissions {
		return new Epicformbuilder_Repositories_Submissions( new Epicformbuilder_Factories_Form(), new Epicformbuilder_Factories_Submission() );
	}
}
