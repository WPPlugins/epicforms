<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-services-submission-merge.php';
require_once __DIR__ . '/class-epicformbuilder-services-logger.php';
require_once __DIR__ . '/class-epicformbuilder-services-settings.php';
require_once __DIR__ . '/class-epicformbuilder-services-captcha.php';

/**
 * Decides whether a new submission is suspected spam.
 *
 * Suspected spam is never refused and never discarded: the create handler
 * stores it in the spam folder and the visitor sees the normal success
 * message. So every check here errs towards the inbox. A missing signal
 * (a form page cached before this release, an old token) is never spam,
 * and a check that fails for its own reasons is ignored.
 *
 * The checks run in order and the first reason wins. Add-ons (and core's
 * own later checks) add theirs through the `epicforms_spam_verdict` filter.
 * A submission holding a server-recorded payment always goes to the inbox,
 * whatever the checks said.
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Spam_Verdict {

	/**
	 * The hidden honeypot field was filled in.
	 *
	 * @var string
	 */
	public const REASON_HONEYPOT = 'honeypot';

	/**
	 * Sent implausibly soon after the form was loaded.
	 *
	 * @var string
	 */
	public const REASON_TOO_FAST = 'too_fast';

	/**
	 * The site owner moved an inbox entry to the spam folder.
	 *
	 * @var string
	 */
	public const REASON_MANUAL = 'manual';

	/**
	 * Request header the public form sets when its honeypot was filled in.
	 *
	 * Only a flag travels, never what was typed: the value is never stored,
	 * mailed or exported, and an arbitrary value could not be sent as a
	 * header anyway.
	 *
	 * @var string
	 */
	public const HONEYPOT_HEADER = 'X-Epicforms-Hp';

	/**
	 * Fewest seconds between loading a form and submitting it that a person
	 * plausibly needs. Deliberately low: a too-fast entry is only held in the
	 * spam folder, but a person should never land there.
	 *
	 * @var int
	 */
	public const DEFAULT_MIN_SECONDS = 2;

	/**
	 * Decides whether a submission about to be stored is suspected spam.
	 *
	 * @since 1.2.0
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission, after `epicforms_submission_before_create`.
	 * @param Epicformbuilder_Models_Form       $form       The form it was sent to.
	 * @param array                             $context    {
	 *     What the create handler knows about the request.
	 *
	 *     @type WP_REST_Request                         $request The submission request.
	 *     @type Epicformbuilder_Models_Submission_Token $token   The verified submission token.
	 *     @type array                                   $pending Recorded pending values, field_id => item_key => row.
	 * }
	 *
	 * @return string|null The reason (at most 32 characters), or null for the inbox.
	 */
	public static function judge( $submission, $form, array $context ): ?string {
		$reason = null;

		foreach ( self::checks() as $check ) {
			try {
				$reason = self::reason( call_user_func( $check, $submission, $form, $context ) );
			} catch ( Throwable $e ) {
				self::log_failure( 'spam check', $e );
				$reason = null;
			}

			if ( null !== $reason ) {
				break;
			}
		}

		try {
			/**
			 * Filters the spam verdict for a new submission.
			 *
			 * Return a short reason (letters, digits, `_` or `-`, at most 32
			 * characters, e.g. `akismet`) to put the submission in the spam
			 * folder, or null for the inbox. The value you receive is core's
			 * own verdict (`honeypot`, `too_fast`, or a captcha's `recaptcha`,
			 * `turnstile`, `hcaptcha` or `captcha_missing`) or null.
			 *
			 * A spam entry is still stored and the visitor still sees the
			 * success message, but `epicforms_submission_after_create` does
			 * not fire for it, so no notification, integration or statistic
			 * runs until the owner marks it Not spam. When unsure, return null:
			 * a spam entry in the inbox costs less than a lead hidden in spam.
			 *
			 * A submission holding a value of a `SINGLE` attesting component
			 * (a payment) goes to the inbox whatever this returns.
			 *
			 * @since 1.2.0
			 *
			 * @param string|null                       $reason     Spam reason so far, or null.
			 * @param Epicformbuilder_Models_Submission $submission The submission.
			 * @param Epicformbuilder_Models_Form       $form       The form.
			 * @param array                             $context    `request`, `token` and `pending`, as passed to judge().
			 */
			$reason = self::reason( apply_filters( 'epicforms_spam_verdict', $reason, $submission, $form, $context ) );
		} catch ( Throwable $e ) {
			// A broken listener must not cost the visitor their submission
			// (the handler would answer 500): keep core's own verdict.
			self::log_failure( 'epicforms_spam_verdict', $e );
		}

		if ( null !== $reason && self::has_recorded_payment( $form, (array) ( $context['pending'] ?? [] ) ) ) {
			// Money may have been taken, and payment add-ons act on
			// epicforms_submission_after_create.
			return null;
		}

		return $reason;
	}

	/**
	 * Core's checks, in order. Each is called with ( $submission, $form,
	 * $context ) and returns a reason or null.
	 *
	 * The captcha comes last, so a honeypot or too-fast catch keeps its own
	 * reason and says nothing to the captcha problem alert.
	 *
	 * @return callable[]
	 */
	private static function checks(): array {
		return [
			[ self::class, 'check_honeypot' ],
			[ self::class, 'check_timing' ],
			[ Epicformbuilder_Services_Captcha::class, 'check' ],
		];
	}

	/**
	 * Honeypot: the hidden field a person never sees was filled in.
	 *
	 * @since 1.2.0
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 * @param array                             $context    Request context.
	 *
	 * @return string|null
	 */
	public static function check_honeypot( $submission, $form, array $context ): ?string {
		if ( ! self::honeypot_enabled() ) {
			return null;
		}

		$request = $context['request'] ?? null;

		if ( ! $request instanceof WP_REST_Request ) {
			return null;
		}

		// No header (a page cached before this release, or no honeypot
		// rendered) counts as empty.
		$flag = trim( (string) $request->get_header( self::HONEYPOT_HEADER ) );

		return '' !== $flag && '0' !== $flag ? self::REASON_HONEYPOT : null;
	}

	/**
	 * Timing: sent sooner after the form loaded than a person could.
	 *
	 * Measured from the submission token's issue time, which the server
	 * signed, rather than from anything the browser says. A token without an
	 * issue time (issued before this release) is never too fast.
	 *
	 * @since 1.2.0
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 * @param array                             $context    Request context.
	 *
	 * @return string|null
	 */
	public static function check_timing( $submission, $form, array $context ): ?string {
		$token = $context['token'] ?? null;

		if ( ! $token instanceof Epicformbuilder_Models_Submission_Token || null === $token->issued_at ) {
			return null;
		}

		/**
		 * Filters the fewest seconds between loading a form and submitting it.
		 *
		 * A submission sent sooner goes to the spam folder with the reason
		 * `too_fast`. Return 0 to switch the check off.
		 *
		 * @since 1.2.0
		 *
		 * @param int                         $seconds Minimum seconds. Default 2.
		 * @param Epicformbuilder_Models_Form $form    The form.
		 */
		$minimum = (int) apply_filters( 'epicforms_spam_min_seconds', self::DEFAULT_MIN_SECONDS, $form );

		if ( $minimum <= 0 ) {
			return null;
		}

		$elapsed = time() - $token->issued_at;

		// A negative value means the clock moved, not a bot.
		return $elapsed >= 0 && $elapsed < $minimum ? self::REASON_TOO_FAST : null;
	}

	/**
	 * Whether the public form renders the honeypot and the server checks it.
	 *
	 * On for every form unless the owner switched it off in Settings.
	 *
	 * @since 1.2.0
	 *
	 * @return bool
	 */
	public static function honeypot_enabled(): bool {
		// Read the stored setting itself: the settings service caches it per request.
		$settings = Epicformbuilder_Owner_Settings::get( 'epicforms_settings', [] );

		return ! is_array( $settings )
			|| ! array_key_exists( Epicformbuilder_Services_Settings::SETTING_HONEYPOT, $settings )
			|| false !== (bool) $settings[ Epicformbuilder_Services_Settings::SETTING_HONEYPOT ];
	}

	/**
	 * Whether pending values hold a recorded value for a `SINGLE` attesting
	 * field of this form (in practice, a payment).
	 *
	 * @since 1.2.0
	 *
	 * @param Epicformbuilder_Models_Form $form    The form.
	 * @param array                       $pending field_id => item_key => row.
	 *
	 * @return bool
	 */
	public static function has_recorded_payment( $form, array $pending ): bool {
		foreach ( self::single_attesting_field_ids( $form ) as $field_id ) {
			if ( ! empty( $pending[ $field_id ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a stored submission holds a value for a `SINGLE` attesting
	 * field (in practice, a payment). Such an entry can't be marked as spam,
	 * so the spam purge can never remove a payment record.
	 *
	 * Core's own payment component types count even when no add-on has
	 * declared them, so an inactive payment add-on does not unprotect its
	 * entries. Without the form version the fields can't be read, so the
	 * answer is yes.
	 *
	 * @since 1.2.0
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form|null  $form       The form at the submission's revision.
	 *
	 * @return bool
	 */
	public static function holds_payment( $submission, $form ): bool {
		if ( ! isset( $form->json->steps ) ) {
			return true;
		}

		$known = [
			Epicformbuilder_Models_Form_Json_Field::TYPE_PAYPAL,
			Epicformbuilder_Models_Form_Json_Field::TYPE_STRIPE,
			Epicformbuilder_Models_Form_Json_Field::TYPE_AUTHORIZE_NET,
		];

		$ids = self::single_attesting_field_ids( $form );

		foreach ( $form->json->steps as $step ) {
			foreach ( (array) ( $step->fields ?? [] ) as $field ) {
				if ( in_array( (string) $field->component, $known, true ) ) {
					$ids[] = (string) $field->id;
				}
			}
		}

		$json = is_array( $submission->json ?? null ) ? $submission->json : [];

		foreach ( array_unique( $ids ) as $field_id ) {
			if ( ! empty( $json[ $field_id ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Ids of the form's fields whose component is a `SINGLE` attesting one.
	 *
	 * @param Epicformbuilder_Models_Form $form The form.
	 *
	 * @return string[]
	 */
	private static function single_attesting_field_ids( $form ): array {
		if ( ! isset( $form->json->steps ) ) {
			return [];
		}

		$attesting = Epicformbuilder_Services_Submission_Merge::attesting_components();

		$ids = [];

		foreach ( $form->json->steps as $step ) {
			foreach ( (array) ( $step->fields ?? [] ) as $field ) {
				$component = (string) ( $field->component ?? '' );

				if ( isset( $attesting[ $component ] ) && Epicformbuilder_Services_Submission_Merge::SINGLE === $attesting[ $component ] ) {
					$ids[] = (string) $field->id;
				}
			}
		}

		return $ids;
	}

	/**
	 * A check's or filter's answer as a storable reason, or null.
	 *
	 * @param mixed $reason Raw answer.
	 *
	 * @return string|null
	 */
	private static function reason( $reason ): ?string {
		if ( ! is_string( $reason ) ) {
			return null;
		}

		$reason = substr( sanitize_key( $reason ), 0, 32 );

		return '' === $reason ? null : $reason;
	}

	/**
	 * Logs a check that threw.
	 *
	 * @param string    $what Which check.
	 * @param Throwable $e    What it threw.
	 *
	 * @return void
	 */
	private static function log_failure( string $what, Throwable $e ): void {
		Epicformbuilder_Services_Logger::log(
			sprintf( '%1$s failed, submission sent to the inbox: %2$s in %3$s:%4$d', $what, $e->getMessage(), $e->getFile(), $e->getLine() ),
			Epicformbuilder_Services_Logger::LEVEL_ERROR
		);
	}
}
