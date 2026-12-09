<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-availability.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/class-epicformbuilder-services-logger.php';
require_once __DIR__ . '/class-epicformbuilder-services-pending-values.php';
require_once __DIR__ . '/class-epicformbuilder-services-spam-verdict.php';

/**
 * Whether a form takes an entry right now, and what to tell the visitor when
 * it doesn't: the owner's switch, the opening and closing dates, the cap on
 * the form's entries and the cap per person.
 *
 * Dates and calendar periods ("today", "this week") are the site's: they
 * follow `wp_timezone()` and the Settings > General week start, and are
 * turned into UTC for the entry counts (the database is UTC).
 *
 * @since 1.3.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Availability {

	const OPEN         = 'open';
	const NOT_OPEN     = 'not_open';
	const CLOSED       = 'closed';
	const PERIOD_LIMIT = 'period_limit';
	const PERSON_LIMIT = 'person_limit';

	/** Cron action that carries on filling entries' emails (see backfill_person_email()). */
	const BACKFILL_HOOK = 'epicforms_backfill_person_email';

	/** Entries filled per query, and per run before the rest is left to cron. */
	const BACKFILL_BATCH = 500;
	const BACKFILL_RUN   = 2000;

	/**
	 * The calendar period around a moment, as UTC bounds for counting entries.
	 *
	 * @param string            $period  `day`, `week`, `month` or `year`; anything else (`lifetime`, `ever`) is no period.
	 * @param DateTimeImmutable $now_utc The moment.
	 *
	 * @return array{start: string, end: string}|null `Y-m-d H:i:s` UTC, start inclusive and end exclusive; null for no period.
	 */
	public static function period_bounds( string $period, DateTimeImmutable $now_utc ): ?array {
		if ( ! in_array( $period, Epicformbuilder_Models_Form_Json_Availability::PERIODS, true ) ) {
			return null;
		}

		$local = $now_utc->setTimezone( wp_timezone() );
		$day   = $local->setTime( 0, 0, 0 );

		switch ( $period ) {
			case 'week':
				$back  = ( (int) $local->format( 'w' ) - (int) get_option( 'start_of_week', 0 ) + 7 ) % 7;
				$start = $day->modify( '-' . $back . ' days' );
				$end   = $start->modify( '+7 days' );
				break;
			case 'month':
				$start = $day->setDate( (int) $local->format( 'Y' ), (int) $local->format( 'n' ), 1 );
				$end   = $start->modify( '+1 month' );
				break;
			case 'year':
				$start = $day->setDate( (int) $local->format( 'Y' ), 1, 1 );
				$end   = $start->modify( '+1 year' );
				break;
			default:
				$start = $day;
				$end   = $start->modify( '+1 day' );
		}

		$utc = new DateTimeZone( 'UTC' );

		return [
			'start' => $start->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			'end'   => $end->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
		];
	}

	/**
	 * An email the way entries store it, so a guest typing ` Foo@Example.COM `
	 * is the person who sent `foo@example.com`.
	 *
	 * @param string $email Raw email.
	 *
	 * @return string
	 */
	public static function normalize_email( string $email ): string {
		return strtolower( trim( $email ) );
	}

	/**
	 * The Email field that identifies a guest for the per-person limit.
	 *
	 * @param Epicformbuilder_Models_Form $form The form.
	 *
	 * @return string Its id, or '' when none is chosen or it's no longer an Email field of the form.
	 */
	public static function person_email_field( Epicformbuilder_Models_Form $form ): string {
		$id = self::settings( $form )['person']['emailField'];
		if ( '' === $id ) {
			return '';
		}

		foreach ( (array) ( $form->json->steps ?? [] ) as $step ) {
			foreach ( (array) ( $step->fields ?? [] ) as $field ) {
				if ( $field->id === $id && Epicformbuilder_Models_Form_Json_Field::TYPE_EMAIL === $field->component ) {
					return $id;
				}
			}
		}

		return '';
	}

	/**
	 * Whether the form has a cap on its entries or on one person's.
	 *
	 * @param Epicformbuilder_Models_Form $form The form.
	 *
	 * @return bool
	 */
	public static function limits_enabled( Epicformbuilder_Models_Form $form ): bool {
		$settings = self::settings( $form );

		return $settings['total']['enabled'] || $settings['person']['enabled'];
	}

	/**
	 * The email that identifies the sender of a submission for the per-person
	 * limit, read from the form's chosen Email field.
	 *
	 * A guest must give one when the per-person limit is on: without it they
	 * can't be told apart. A signed-in visitor is counted by their account,
	 * so their email is only kept (for when they later send logged out).
	 *
	 * @param Epicformbuilder_Models_Form $form    The form.
	 * @param mixed                       $json    The submission's values, by field ID.
	 * @param int                         $user_id Signed-in user ID, or 0.
	 *
	 * @return string|WP_Error The normalized email, or '' when the form doesn't
	 *                         need one; a 400 error naming the field when a guest's is missing or invalid.
	 */
	public static function person_email( Epicformbuilder_Models_Form $form, $json, int $user_id ) {
		$field = self::settings( $form )['person']['enabled'] ? self::person_email_field( $form ) : '';
		if ( '' === $field ) {
			return '';
		}

		$value = is_array( $json ) && is_string( $json[ $field ] ?? null ) ? self::normalize_email( $json[ $field ] ) : '';
		// The email column is varchar(191): a longer address can't be kept, so it's invalid.
		$valid = '' !== $value && strlen( $value ) <= 191 && false !== is_email( $value );

		if ( $user_id > 0 || $valid ) {
			return $valid ? $value : '';
		}

		return new WP_Error(
			'epicforms_person_email_required',
			'' === $value ? __( 'Please enter your email', 'epicforms' ) : __( 'Please enter a valid email address', 'epicforms' ),
			[
				'status' => 400,
				'field'  => $field,
			]
		);
	}

	/**
	 * Whether the server recorded a settled payment for a submission, the one
	 * reason core lets it through a form that would refuse it.
	 *
	 * Only what the server recorded counts (a value of a `SINGLE` attesting
	 * field), never what the browser sent, and a recorded value with status
	 * `free` (a 100% discount) took no money.
	 *
	 * @param Epicformbuilder_Models_Form $form    The form.
	 * @param array                       $pending Recorded values, as Epicformbuilder_Services_Pending_Values::get() returns them.
	 *
	 * @return bool
	 */
	public static function holds_settled_payment( Epicformbuilder_Models_Form $form, array $pending ): bool {
		$settled = [];

		foreach ( $pending as $field_id => $rows ) {
			foreach ( (array) $rows as $item_key => $row ) {
				$value = is_array( $row ) && is_array( $row['value'] ?? null ) ? $row['value'] : [];

				if ( 'free' !== ( $value['status'] ?? null ) ) {
					$settled[ $field_id ][ $item_key ] = $row;
				}
			}
		}

		return Epicformbuilder_Services_Spam_Verdict::has_recorded_payment( $form, $settled );
	}

	/**
	 * Takes the form's entry-count lock, so two submissions racing for the
	 * last spot are counted one after the other.
	 *
	 * Waits up to five seconds for another submission to the form to finish.
	 *
	 * @param string $form_uid Form UID.
	 *
	 * @return bool Whether the lock is held.
	 */
	public static function lock( string $form_uid ): bool {
		global $wpdb;

		$got = '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, 5 )', self::lock_name( $form_uid ) ) );

		/**
		 * Filters whether the form's entry-count lock was taken.
		 *
		 * @since 1.3.0
		 *
		 * @param bool   $got      Whether MySQL granted the lock.
		 * @param string $form_uid Form UID.
		 */
		$held = (bool) apply_filters( 'epicforms_availability_lock', $got, $form_uid );

		if ( $got && ! $held ) {
			// The caller won't unlock a lock it was told it didn't get.
			self::unlock( $form_uid );
		}

		return $held;
	}

	/**
	 * Releases the form's entry-count lock.
	 *
	 * @param string $form_uid Form UID.
	 */
	public static function unlock( string $form_uid ): void {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', self::lock_name( $form_uid ) ) );
	}

	/**
	 * Turns a submission away: its recorded values (uploads) are released,
	 * since no entry will hold them, and the visitor gets the form's message.
	 *
	 * @param string $token_uid The submission's UID (its token's).
	 * @param array  $pending   Its recorded values, as Epicformbuilder_Services_Pending_Values::get() returns them.
	 * @param array  $state     The state that refuses it, from self::state().
	 *
	 * @return WP_Error 403, with the state's `code` and `message` under `closed`.
	 */
	public static function refuse( string $token_uid, array $pending, array $state ): WP_Error {
		$released = Epicformbuilder_Services_Pending_Values::items( $pending );

		Epicformbuilder_Services_Pending_Values::consume( $token_uid );

		if ( ! empty( $released ) ) {
			/** This action is documented in includes/handlers/class-epicformbuilder-handlers-rest-api-form-submission-create.php */
			do_action( 'epicforms_pending_values_released', $released, $token_uid );
		}

		return self::unavailable( $state );
	}

	/**
	 * The error a closed form gives for a request that needs it open (a
	 * submission, an upload, a captcha check): 403 with the state's `code` and
	 * `message` under `closed`, the shape the public form reads.
	 *
	 * @param array $state The state that refuses the request, from self::state().
	 *
	 * @return WP_Error
	 */
	public static function unavailable( array $state ): WP_Error {
		return new WP_Error(
			'epicforms_form_unavailable',
			$state['message'],
			[
				'status' => 403,
				'closed' => [
					'code'    => $state['code'],
					'message' => $state['message'],
				],
			]
		);
	}

	/**
	 * The MySQL lock name for a form.
	 *
	 * @param string $form_uid Form UID.
	 *
	 * @return string
	 */
	private static function lock_name( string $form_uid ): string {
		$name = 'epicforms_limit_' . $form_uid;

		// MySQL refuses lock names over 64 characters; a UUID fits.
		return strlen( $name ) > 64 ? 'epicforms_limit_' . md5( $form_uid ) : $name;
	}

	/**
	 * Whether the form takes an entry from this visitor now.
	 *
	 * Checked in order: the owner's switch, the opening date, the closing
	 * date, the cap on the form, the cap on the person. A person is only
	 * checked when they can be told apart: a signed-in user, or a guest whose
	 * email is known.
	 *
	 * @param Epicformbuilder_Models_Form $form    The published form.
	 * @param int                         $user_id Signed-in user ID, or 0.
	 * @param string                      $email   The guest's email as typed (normalized here), or ''.
	 * @param DateTimeImmutable|null      $now_utc The moment to check, UTC; now by default.
	 *
	 * @return array{code: string, message: string, reason: string} `message` is for the visitor; `reason` is
	 *                                                              a short explanation for the owner.
	 */
	public static function state( Epicformbuilder_Models_Form $form, int $user_id = 0, string $email = '', ?DateTimeImmutable $now_utc = null ): array {
		$now_utc  = $now_utc ?? new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
		$email    = self::normalize_email( $email );
		$settings = self::settings( $form );
		$state    = self::evaluate( $form, $settings, $user_id, $email, $now_utc );

		/**
		 * Filters whether a form takes an entry, after core's own checks.
		 *
		 * @since 1.3.0
		 *
		 * @param array{code: string, message: string, reason: string} $state   `code` is one of the Epicformbuilder_Services_Availability constants.
		 * @param Epicformbuilder_Models_Form                           $form    The published form.
		 * @param int                                                   $user_id Signed-in user ID, or 0.
		 * @param string                                                $email   The guest's normalized email, or ''.
		 */
		$filtered = apply_filters( 'epicforms_form_availability', $state, $form, $user_id, $email );

		return self::is_state( $filtered ) ? $filtered : $state;
	}

	/**
	 * Counts a form's earlier entries towards its per-person limit when it is
	 * published: the `epicforms_form_published` listener.
	 *
	 * @since 1.3.0
	 *
	 * @param mixed $form The published form.
	 *
	 * @return void
	 */
	public static function form_published( $form ): void {
		if ( $form instanceof Epicformbuilder_Models_Form ) {
			self::fill_person_emails( $form, 0 );
		}
	}

	/**
	 * Fills the `email` of a form's existing entries from its per-person
	 * limit's Email field, so entries sent before the limit was published
	 * count too. Always recomputes, which covers an owner choosing another
	 * field. Does nothing unless the published form has the person limit on
	 * with an Email field chosen.
	 *
	 * Fills up to BACKFILL_RUN entries now and, when there may be more,
	 * schedules a cron event (BACKFILL_HOOK) that carries on from the next
	 * offset, so a large form doesn't time out a request.
	 *
	 * @since 1.3.0
	 *
	 * @param string $form_uid The form.
	 * @param int    $offset   Entries (in `uid` order) already done.
	 * @param string $owner    The owner whose entries these are. An event
	 *                         scheduled before 1.6.0 has no third argument and
	 *                         runs as owner ''.
	 *
	 * @return void
	 */
	public static function backfill_person_email( string $form_uid, int $offset = 0, string $owner = '' ): void {
		// Cron can't tell the owner: the event names it. A malformed one (an
		// event written by hand) is logged, not left to end the cron run.
		try {
			Epicformbuilder_Owner::run_as(
				$owner,
				static function () use ( $form_uid, $offset ): void {
					$form = ( new Epicformbuilder_Repositories_Forms( new Epicformbuilder_Factories_Form() ) )->get( $form_uid );

					if ( $form instanceof Epicformbuilder_Models_Form && ! $form->is_deleted ) {
						self::fill_person_emails( $form, max( 0, $offset ) );
					}
				}
			);
		} catch ( InvalidArgumentException $e ) {
			Epicformbuilder_Services_Logger::log( 'The email backfill of form ' . $form_uid . ' was refused: ' . $e->getMessage(), Epicformbuilder_Services_Logger::LEVEL_ERROR );
		}
	}

	/**
	 * One run of the backfill.
	 *
	 * @param Epicformbuilder_Models_Form $form   The published form.
	 * @param int                         $offset Entries already done.
	 *
	 * @return void
	 */
	private static function fill_person_emails( Epicformbuilder_Models_Form $form, int $offset ): void {
		$field = self::settings( $form )['person']['enabled'] ? self::person_email_field( $form ) : '';
		if ( '' === $field ) {
			return;
		}

		$repository = new Epicformbuilder_Repositories_Submissions( new Epicformbuilder_Factories_Form(), new Epicformbuilder_Factories_Submission() );
		$done       = 0;

		while ( $done < self::BACKFILL_RUN ) {
			$rows = $repository->fill_person_email( $form->uid, $field, $offset, self::BACKFILL_BATCH );
			if ( 0 === $rows ) {
				return;
			}

			$offset += $rows;
			$done   += $rows;
		}

		// The event carries the owner it runs as (since 1.6.0). Owner '' keeps
		// the two-argument event of earlier versions.
		$owner = Epicformbuilder_Owner::current();
		$args  = '' === $owner ? [ $form->uid, $offset ] : [ $form->uid, $offset, $owner ];

		wp_schedule_single_event( time(), self::BACKFILL_HOOK, $args );
	}

	/**
	 * The form's settings, complete and checked.
	 *
	 * @param Epicformbuilder_Models_Form $form The form.
	 *
	 * @return array<string, mixed> The form's settings, complete and checked.
	 */
	private static function settings( Epicformbuilder_Models_Form $form ): array {
		return Epicformbuilder_Models_Form_Json_Availability::sanitize( $form->json->availability ?? [] );
	}

	/**
	 * Whether a filter's result is still a usable state.
	 *
	 * @param mixed $state A filter's result.
	 *
	 * @return bool Whether it still has a code and texts.
	 */
	private static function is_state( $state ): bool {
		return is_array( $state ) && is_string( $state['code'] ?? null ) && is_string( $state['message'] ?? null ) && is_string( $state['reason'] ?? null );
	}

	/**
	 * Builds a state.
	 *
	 * @param string $code    One of the constants.
	 * @param string $message For the visitor.
	 * @param string $reason  For the owner.
	 *
	 * @return array{code: string, message: string, reason: string}
	 */
	private static function result( string $code, string $message, string $reason = '' ): array {
		return [
			'code'    => $code,
			'message' => $message,
			'reason'  => $reason,
		];
	}

	/**
	 * Runs core's checks in order and reports the first that stops the entry.
	 *
	 * @param Epicformbuilder_Models_Form $form     The form.
	 * @param array<string, mixed>        $settings Checked settings.
	 * @param int                         $user_id  Signed-in user ID, or 0.
	 * @param string                      $email    Normalized email, or ''.
	 * @param DateTimeImmutable           $now_utc  The moment.
	 *
	 * @return array{code: string, message: string, reason: string}
	 */
	private static function evaluate( Epicformbuilder_Models_Form $form, array $settings, int $user_id, string $email, DateTimeImmutable $now_utc ): array {
		$messages = $settings['messages'];
		$closed   = '' !== $messages['closed'] ? $messages['closed'] : __( 'This form is closed.', 'epicforms' );

		if ( ! Epicformbuilder_Repositories_Form_Drafts::is_accepting( $form->uid ) ) {
			return self::result( self::CLOSED, $closed, __( 'Accepting entries is off', 'epicforms' ) );
		}

		$opens = self::moment( $settings['opensAt'] );
		if ( null !== $opens && $now_utc < $opens ) {
			$when = self::format_moment( $opens );

			return self::result(
				self::NOT_OPEN,
				str_replace(
					'{date}',
					$when,
					'' !== $messages['notOpen'] ? $messages['notOpen'] : __( "This form isn't open yet. It opens on {date}.", 'epicforms' )
				),
				/* translators: %s: the date and time the form opens, in the site's format. */
				sprintf( __( 'Opens %s', 'epicforms' ), $when )
			);
		}

		$closes = self::moment( $settings['closesAt'] );
		if ( null !== $closes && $now_utc >= $closes ) {
			return self::result(
				self::CLOSED,
				$closed,
				/* translators: %s: the date and time the form closed, in the site's format. */
				sprintf( __( 'Closed on %s', 'epicforms' ), self::format_moment( $closes ) )
			);
		}

		$submissions = new Epicformbuilder_Repositories_Submissions( new Epicformbuilder_Factories_Form(), new Epicformbuilder_Factories_Submission() );

		$total = $settings['total'];
		if ( $total['enabled'] ) {
			$bounds = self::period_bounds( $total['period'], $now_utc );
			$count  = $submissions->count_entries( $form->uid, $bounds['start'] ?? null, $bounds['end'] ?? null );

			if ( $count >= $total['count'] ) {
				if ( null === $bounds ) {
					return self::result(
						self::CLOSED,
						$closed,
						self::count_reason(
							/* translators: %d: the most entries the form takes. */
							_n( 'The limit of %d entry is reached', 'The limit of %d entries is reached', $total['count'], 'epicforms' ),
							$total['count']
						)
					);
				}

				return self::result(
					self::PERIOD_LIMIT,
					'' !== $messages['periodLimit'] ? $messages['periodLimit'] : self::period_limit_message( $total['period'] ),
					self::period_limit_reason( $total['period'], $total['count'] )
				);
			}
		}

		$person = $settings['person'];
		if ( $person['enabled'] && ( $user_id > 0 || '' !== $email ) ) {
			$bounds = self::period_bounds( $person['period'], $now_utc );
			$count  = $submissions->count_person_entries( $form->uid, $user_id, $email, $bounds['start'] ?? null, $bounds['end'] ?? null );

			if ( $count >= $person['count'] ) {
				return self::result(
					self::PERSON_LIMIT,
					'' !== $messages['personLimit'] ? $messages['personLimit'] : __( "You've already sent this form.", 'epicforms' ),
					self::person_limit_reason( $person['period'], $person['count'] )
				);
			}
		}

		return self::result( self::OPEN, '' );
	}

	/**
	 * A stored site wall-clock time as a moment.
	 *
	 * @param string $value `Y-m-d H:i` in the site time zone, or ''.
	 *
	 * @return DateTimeImmutable|null
	 */
	private static function moment( string $value ): ?DateTimeImmutable {
		if ( '' === $value ) {
			return null;
		}

		$moment = DateTimeImmutable::createFromFormat( '!' . Epicformbuilder_Models_Form_Json_Availability::DATE_FORMAT, $value, wp_timezone() );

		return false === $moment ? null : $moment;
	}

	/**
	 * A moment as text for the visitor and the owner.
	 *
	 * @param DateTimeImmutable $moment A moment.
	 *
	 * @return string In the site's date and time format and time zone.
	 */
	private static function format_moment( DateTimeImmutable $moment ): string {
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $moment->getTimestamp() );
	}

	/**
	 * The default text for a form that is full for the period.
	 *
	 * @param string $period `day`, `week`, `month` or `year`.
	 *
	 * @return string What a visitor reads when the form is full for the period.
	 */
	private static function period_limit_message( string $period ): string {
		switch ( $period ) {
			case 'week':
				return __( "We've reached this week's limit, please come back next week.", 'epicforms' );
			case 'month':
				return __( "We've reached this month's limit, please come back next month.", 'epicforms' );
			case 'year':
				return __( "We've reached this year's limit, please come back next year.", 'epicforms' );
			default:
				return __( "We've reached today's limit, please come back tomorrow.", 'epicforms' );
		}
	}

	/**
	 * The owner-facing reason a form is full for the period.
	 *
	 * @param string $period `day`, `week`, `month` or `year`.
	 * @param int    $count  The limit.
	 *
	 * @return string
	 */
	private static function period_limit_reason( string $period, int $count ): string {
		switch ( $period ) {
			case 'week':
				/* translators: %d: the most entries the form takes in a week. */
				$text = _n( "This week's limit of %d entry is reached", "This week's limit of %d entries is reached", $count, 'epicforms' );
				break;
			case 'month':
				/* translators: %d: the most entries the form takes in a month. */
				$text = _n( "This month's limit of %d entry is reached", "This month's limit of %d entries is reached", $count, 'epicforms' );
				break;
			case 'year':
				/* translators: %d: the most entries the form takes in a year. */
				$text = _n( "This year's limit of %d entry is reached", "This year's limit of %d entries is reached", $count, 'epicforms' );
				break;
			default:
				/* translators: %d: the most entries the form takes in a day. */
				$text = _n( "Today's limit of %d entry is reached", "Today's limit of %d entries is reached", $count, 'epicforms' );
		}

		return self::count_reason( $text, $count );
	}

	/**
	 * The owner-facing reason a person can't send again.
	 *
	 * @param string $period `ever`, `day`, `week`, `month` or `year`.
	 * @param int    $count  The limit.
	 *
	 * @return string
	 */
	private static function person_limit_reason( string $period, int $count ): string {
		switch ( $period ) {
			case 'day':
				/* translators: %d: the most entries one person may send in a day. */
				$text = _n( 'This person has reached their limit of %d entry for today', 'This person has reached their limit of %d entries for today', $count, 'epicforms' );
				break;
			case 'week':
				/* translators: %d: the most entries one person may send in a week. */
				$text = _n( 'This person has reached their limit of %d entry for this week', 'This person has reached their limit of %d entries for this week', $count, 'epicforms' );
				break;
			case 'month':
				/* translators: %d: the most entries one person may send in a month. */
				$text = _n( 'This person has reached their limit of %d entry for this month', 'This person has reached their limit of %d entries for this month', $count, 'epicforms' );
				break;
			case 'year':
				/* translators: %d: the most entries one person may send in a year. */
				$text = _n( 'This person has reached their limit of %d entry for this year', 'This person has reached their limit of %d entries for this year', $count, 'epicforms' );
				break;
			default:
				/* translators: %d: the most entries one person may send. */
				$text = _n( 'This person has reached their limit of %d entry', 'This person has reached their limit of %d entries', $count, 'epicforms' );
		}

		return self::count_reason( $text, $count );
	}

	/**
	 * Puts the limit into an owner-facing reason chosen with _n().
	 *
	 * @param string $text  The singular or plural text, with a %d.
	 * @param int    $count The limit.
	 *
	 * @return string
	 */
	private static function count_reason( string $text, int $count ): string {
		return sprintf( $text, $count );
	}
}
