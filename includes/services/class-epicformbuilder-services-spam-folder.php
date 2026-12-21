<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-services-spam-verdict.php';
require_once __DIR__ . '/class-epicformbuilder-services-logger.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-submission.php';
require_once __DIR__ . '/../privacy/class-epicformbuilder-privacy-classifier.php';

/**
 * What can happen to an entry in the spam folder.
 *
 * - Not spam moves it to the inbox and, unless the owner had put it in the
 *   folder by hand, fires `epicforms_submission_after_create` once with the
 *   latest published form, so notifications and integrations run late
 *   rather than never.
 * - Mark as spam moves an inbox entry to the folder (reason `manual`),
 *   except an entry holding a payment.
 * - Removal (Delete, Delete all spam, the retention purge) deletes the row
 *   for good after asking add-ons to delete the entry's uploaded files, then
 *   fires `epicforms_submission_deleted`. If a file can't be deleted the row
 *   stays, because it is the only record of where the file is, unless the
 *   owner deletes it anyway.
 * - Not spam also fires `epicforms_submission_marked_not_spam`.
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Spam_Folder {

	/**
	 * Days a spam entry is kept before the purge removes it.
	 *
	 * @var int
	 */
	public const DEFAULT_RETENTION_DAYS = 30;

	/**
	 * Entries the hourly purge removes at most per run.
	 *
	 * @var int
	 */
	public const PURGE_BATCH = 50;

	/**
	 * The install-wide option holding the last owner the purge finished with
	 * ('' when the next run starts a new walk over the owners).
	 *
	 * @since 1.6.0
	 *
	 * @var string
	 */
	public const CURSOR_OPTION = 'epicforms_spam_purge_cursor';

	/**
	 * Seconds one maintenance run may spend before it leaves the rest of the
	 * owners to the next run.
	 *
	 * @since 1.6.0
	 *
	 * @var int
	 */
	public const PURGE_SECONDS = 20;

	/**
	 * Owners one maintenance run purges at most, unless the
	 * `epicforms_spam_purge_owners_per_run` filter says otherwise.
	 *
	 * @since 1.6.0
	 *
	 * @var int
	 */
	public const PURGE_OWNERS_PER_RUN = 500;

	/**
	 * Entries one Delete all spam request removes at most; the dashboard
	 * repeats the request while `more` is true.
	 *
	 * @var int
	 */
	public const DELETE_ALL_BATCH = 200;

	/**
	 * Moves an inbox entry to the spam folder by hand.
	 *
	 * Nothing already sent is undone, and statistics are not changed (they
	 * count what arrived).
	 *
	 * @since 1.2.0
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return true|WP_Error
	 * @throws Exception If a stored date cannot be parsed.
	 */
	public static function mark_spam( string $uid ) {
		$found = self::submissions()->get( $uid );

		$submission = $found['submission'];
		$form       = $found['form'];

		if ( $submission instanceof Epicformbuilder_Models_No_Submission ) {
			return self::not_found();
		}

		if ( ! Epicformbuilder_Repositories_Submissions::spam_columns_exist() ) {
			return new WP_Error(
				'epicforms_spam_unavailable',
				__( 'The spam folder is not ready yet. Reload the page to finish updating Epic Forms, then try again.', 'epicforms' ),
				[ 'status' => 503 ]
			);
		}

		if ( $submission->is_spam() ) {
			return new WP_Error( 'epicforms_already_spam', __( 'This entry is already in the spam folder.', 'epicforms' ), [ 'status' => 409 ] );
		}

		if ( Epicformbuilder_Services_Spam_Verdict::holds_payment( $submission, $form ) ) {
			return new WP_Error(
				'epicforms_spam_paid',
				__( 'Entries with a payment can\'t be marked as spam.', 'epicforms' ),
				[ 'status' => 409 ]
			);
		}

		if ( ! self::submissions()->mark_spam( $uid, Epicformbuilder_Services_Spam_Verdict::REASON_MANUAL ) ) {
			return new WP_Error( 'epicforms_already_spam', __( 'This entry is already in the spam folder.', 'epicforms' ), [ 'status' => 409 ] );
		}

		$submission->spam_utc    = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
		$submission->spam_reason = Epicformbuilder_Services_Spam_Verdict::REASON_MANUAL;

		self::announce_spam( $submission, $form, Epicformbuilder_Services_Spam_Verdict::REASON_MANUAL );

		return true;
	}

	/**
	 * Moves a spam entry to the inbox.
	 *
	 * @since 1.2.0
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return array|WP_Error {
	 *     @type bool   $notified Whether `epicforms_submission_after_create` fired.
	 *     @type string $message  What the owner should be told, or ''.
	 * }
	 * @throws Exception If a stored date cannot be parsed.
	 */
	public static function not_spam( string $uid ) {
		$found      = self::submissions()->get( $uid );
		$submission = $found['submission'];

		if ( $submission instanceof Epicformbuilder_Models_No_Submission ) {
			return self::not_found();
		}

		if ( ! $submission->is_spam() ) {
			return new WP_Error( 'epicforms_not_spam', __( 'This entry is not in the spam folder.', 'epicforms' ), [ 'status' => 409 ] );
		}

		$reason = (string) $submission->spam_reason;

		// Only the request that actually moves the entry goes on, so two
		// clicks at once can't send the notifications twice.
		if ( ! self::submissions()->clear_spam( $uid ) ) {
			return new WP_Error( 'epicforms_not_spam', __( 'This entry is not in the spam folder.', 'epicforms' ), [ 'status' => 409 ] );
		}

		$submission->spam_utc            = null;
		$submission->spam_reason         = null;
		$submission->spam_files_kept_utc = null;

		self::announce_not_spam( $submission, $found['form'], $reason );

		if ( Epicformbuilder_Services_Spam_Verdict::REASON_MANUAL === $reason ) {
			// It was an inbox entry once, so after_create already fired for it.
			return [
				'notified' => false,
				'message'  => '',
			];
		}

		$form = ( new Epicformbuilder_Repositories_Forms( new Epicformbuilder_Factories_Form() ) )->get( $submission->form_uid );

		if ( $form instanceof Epicformbuilder_Models_No_Form || ! empty( $form->is_deleted ) ) {
			return [
				'notified' => false,
				'message'  => __( 'The entry is back in the inbox. Its form has been deleted, so no notifications were sent.', 'epicforms' ),
			];
		}

		try {
			/** This action is documented in includes/handlers/class-epicformbuilder-handlers-rest-api-form-submission-create.php */
			do_action( 'epicforms_submission_after_create', $submission, $form );
		} catch ( Throwable $e ) {
			// Same as the create handler: the entry is restored either way.
			Epicformbuilder_Services_Logger::error(
				'epicforms_submission_addon_failed',
				$e->getMessage(),
				[
					'hook'       => 'epicforms_submission_after_create',
					'submission' => $uid,
					'form'       => $submission->form_uid,
					'restored'   => true,
					'exception'  => get_class( $e ),
					'file'       => $e->getFile(),
					'line'       => $e->getLine(),
				]
			);
		}

		return [
			'notified' => true,
			'message'  => '',
		];
	}

	/**
	 * Deletes a spam entry for good: its uploaded files, then its row.
	 *
	 * @since 1.2.0
	 *
	 * @param string $uid   Submission UID.
	 * @param bool   $force Delete the row even when files could not be removed.
	 *
	 * @return array|WP_Error {
	 *     @type bool     $removed Whether the row is gone.
	 *     @type string[] $kept    Files that could not be removed from storage.
	 * }
	 * @throws Exception If a stored date cannot be parsed.
	 */
	public static function remove( string $uid, bool $force = false ) {
		$found      = self::submissions()->get( $uid );
		$submission = $found['submission'];

		if ( $submission instanceof Epicformbuilder_Models_No_Submission ) {
			return self::not_found();
		}

		if ( ! $submission->is_spam() ) {
			return new WP_Error( 'epicforms_not_spam', __( 'This entry is not in the spam folder.', 'epicforms' ), [ 'status' => 409 ] );
		}

		$kept = self::remove_files( $submission, $found['form'] );

		if ( [] !== $kept && ! $force ) {
			self::submissions()->mark_spam_files_kept( $uid );

			return [
				'removed' => false,
				'kept'    => $kept,
			];
		}

		if ( [] !== $kept ) {
			Epicformbuilder_Services_Logger::log(
				sprintf( 'Spam entry %1$s deleted although %2$d uploaded file(s) could not be removed from storage.', $uid, count( $kept ) ),
				Epicformbuilder_Services_Logger::LEVEL_INFO
			);
		}

		$removed = self::submissions()->remove( $uid );

		if ( $removed ) {
			self::announce_deleted( $submission, $found['form'] );
		}

		return [
			'removed' => $removed,
			'kept'    => $kept,
		];
	}

	/**
	 * Deletes every spam entry of one form, or of every form, whose files
	 * can be removed. Entries whose files could not be removed stay, with
	 * their warning, for the owner to retry one by one. Works in batches so
	 * one request does not run out of time; `more` says whether to ask again.
	 *
	 * @since 1.2.0
	 *
	 * @param string|null $form_uid Form UID, or null for every form.
	 *
	 * @return array{removed: int, kept: int, more: bool}
	 * @throws Exception If a stored date cannot be parsed.
	 */
	public static function remove_all( ?string $form_uid ): array {
		$removed = 0;
		$kept    = 0;
		$budget  = self::DELETE_ALL_BATCH;

		while ( $budget > 0 ) {
			$uids = self::submissions()->spam_uids( $form_uid, min( 50, $budget ) );

			if ( empty( $uids ) ) {
				return [
					'removed' => $removed,
					'kept'    => $kept,
					'more'    => false,
				];
			}

			foreach ( $uids as $uid ) {
				--$budget;
				$result = self::remove( $uid );

				if ( is_wp_error( $result ) || ! $result['removed'] ) {
					++$kept;
				} else {
					++$removed;
				}
			}
		}

		return [
			'removed' => $removed,
			'kept'    => $kept,
			'more'    => [] !== self::submissions()->spam_uids( $form_uid, 1 ),
		];
	}

	/**
	 * Removes spam entries older than the retention period, one batch per
	 * call. Hooked on the hourly maintenance cron.
	 *
	 * @since 1.2.0
	 *
	 * @return int Entries removed.
	 * @throws Exception If a stored date cannot be parsed.
	 */
	public static function purge(): int {
		/**
		 * Filters how many days a spam entry is kept before it is deleted
		 * for good. Return 0 to keep spam until the owner deletes it.
		 *
		 * @since 1.2.0
		 *
		 * @param int $days Days. Default 30.
		 */
		$days = (int) apply_filters( 'epicforms_spam_retention_days', self::DEFAULT_RETENTION_DAYS );

		if ( $days <= 0 ) {
			return 0;
		}

		$cutoff = ( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) )->modify( "-{$days} days" );
		$count  = 0;

		foreach ( self::submissions()->expired_spam_uids( $cutoff, self::PURGE_BATCH ) as $uid ) {
			$result = self::remove( $uid );

			if ( ! is_wp_error( $result ) && $result['removed'] ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * The hourly spam purge of a site with owners: purges as each owner that
	 * has spam entries, in owner order, a batch per owner.
	 *
	 * Owner '' (an ordinary site) goes first at the start of a walk, so with
	 * no other owner this does what purge() alone did. The owners after it
	 * are listed, up to `epicforms_spam_purge_owners_per_run` of them (500)
	 * per run, and the run stops after PURGE_SECONDS. The last owner done is
	 * kept in the install-wide option CURSOR_OPTION, and the next run goes on
	 * after it; reaching the end wraps the cursor to ''. An owner that fails
	 * (a retention filter that throws, say) is logged and skipped.
	 *
	 * @since 1.6.0
	 *
	 * @return int Entries removed.
	 */
	public static function purge_owners(): int {
		$started = microtime( true );

		/**
		 * Filters how many owners one hourly spam purge goes through.
		 *
		 * @since 1.6.0
		 *
		 * @param int $owners Owners per run. Default 500.
		 */
		$limit  = max( 1, (int) apply_filters( 'epicforms_spam_purge_owners_per_run', self::PURGE_OWNERS_PER_RUN ) );
		$cursor = (string) get_option( self::CURSOR_OPTION, '' );
		$listed = self::submissions()->spam_purge_owners( $cursor, $limit );
		$next   = $cursor;
		$count  = 0;
		$done   = true;

		if ( '' === $cursor ) {
			$count += self::purge_as( '' );
		}

		foreach ( $listed as $index => $owner ) {
			if ( $index > 0 && microtime( true ) - $started >= self::PURGE_SECONDS ) {
				$done = false;
				break;
			}

			$count += self::purge_as( $owner );
			$next   = $owner;
		}

		if ( $done && count( $listed ) < $limit ) {
			$next = '';
		}

		if ( $next !== $cursor ) {
			update_option( self::CURSOR_OPTION, $next, false );
		}

		return $count;
	}

	/**
	 * One owner's purge; a failure is logged and counts nothing.
	 *
	 * @param string $owner The owner.
	 *
	 * @return int Entries removed.
	 */
	private static function purge_as( string $owner ): int {
		try {
			return (int) Epicformbuilder_Owner::run_as(
				$owner,
				static function (): int {
					return self::purge();
				}
			);
		} catch ( Throwable $e ) {
			Epicformbuilder_Services_Logger::log(
				sprintf( 'The spam purge failed for owner "%1$s": %2$s in %3$s:%4$d', $owner, $e->getMessage(), $e->getFile(), $e->getLine() ),
				Epicformbuilder_Services_Logger::LEVEL_ERROR
			);

			return 0;
		}
	}

	/**
	 * The spam state of an entry, as the dashboard shows it.
	 *
	 * @since 1.2.0
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 *
	 * @return array|null Null for an inbox entry.
	 */
	public static function describe( $submission ): ?array {
		if ( ! $submission instanceof Epicformbuilder_Models_Submission || ! $submission->is_spam() ) {
			return null;
		}

		return [
			'reason'    => (string) $submission->spam_reason,
			'utc'       => $submission->spam_utc->getTimestamp(),
			'filesKept' => null !== $submission->spam_files_kept_utc,
		];
	}

	/**
	 * Fires the action that replaces `epicforms_submission_after_create` for
	 * spam. A listener failing never undoes the spam move.
	 *
	 * @since 1.2.0
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 * @param string                            $reason     Why it is spam.
	 *
	 * @return void
	 */
	public static function announce_spam( $submission, $form, string $reason ): void {
		try {
			/**
			 * Fires when a submission goes to the spam folder: when it arrives
			 * as suspected spam (instead of `epicforms_submission_after_create`,
			 * which does not fire for it), and when the owner marks an inbox
			 * entry as spam (reason `manual`; after_create already fired then).
			 *
			 * @since 1.2.0
			 *
			 * @param Epicformbuilder_Models_Submission $submission The submission.
			 * @param Epicformbuilder_Models_Form       $form       The form.
			 * @param string                            $reason     `honeypot`, `too_fast`, `manual`, or an add-on's reason.
			 */
			do_action( 'epicforms_submission_marked_spam', $submission, $form, $reason );
		} catch ( Throwable $e ) {
			self::log_addon_failure( 'epicforms_submission_marked_spam', $submission, $e );
		}
	}

	/**
	 * Fires the action for an entry that left the spam folder for the inbox.
	 * A listener failing never undoes the move.
	 *
	 * @since 1.4.0
	 *
	 * @param Epicformbuilder_Models_Submission $submission      The submission, its spam fields already cleared.
	 * @param Epicformbuilder_Models_Form       $form            The form at the submission's revision.
	 * @param string                            $previous_reason Why it was spam.
	 *
	 * @return void
	 */
	public static function announce_not_spam( $submission, $form, string $previous_reason ): void {
		try {
			/**
			 * Fires once when a submission moves out of the spam folder into
			 * the inbox (the owner chose Not spam). It fires for every entry,
			 * also one the owner had put in the folder by hand, where
			 * `epicforms_submission_after_create` does not fire again.
			 *
			 * @since 1.4.0
			 *
			 * @param Epicformbuilder_Models_Submission $submission      The submission, its spam fields cleared.
			 * @param Epicformbuilder_Models_Form       $form            The form at the submission's revision, or a No_Form.
			 * @param string                            $previous_reason `honeypot`, `too_fast`, `manual`, or an add-on's reason.
			 */
			do_action( 'epicforms_submission_marked_not_spam', $submission, $form, $previous_reason );
		} catch ( Throwable $e ) {
			self::log_addon_failure( 'epicforms_submission_marked_not_spam', $submission, $e );
		}
	}

	/**
	 * Fires the action for an entry that was just deleted (soft or for good).
	 * A listener failing never undoes the delete.
	 *
	 * @since 1.4.0
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission, as loaded before the delete.
	 * @param Epicformbuilder_Models_Form       $form       The form at the submission's revision.
	 *
	 * @return void
	 */
	public static function announce_deleted( $submission, $form ): void {
		try {
			/**
			 * Fires once after a submission was deleted: an inbox entry moved
			 * to the trash, or a spam entry deleted for good (Delete, Delete
			 * all spam, the retention purge). It does not fire when the delete
			 * failed, or when a spam entry is kept because its files could not
			 * be removed.
			 *
			 * @since 1.4.0
			 *
			 * @param Epicformbuilder_Models_Submission $submission The submission, as loaded before the delete.
			 * @param Epicformbuilder_Models_Form       $form       The form at the submission's revision, or a No_Form.
			 */
			do_action( 'epicforms_submission_deleted', $submission, $form );
		} catch ( Throwable $e ) {
			self::log_addon_failure( 'epicforms_submission_deleted', $submission, $e );
		}
	}

	/**
	 * Logs an add-on's spam folder listener that threw, with one code for
	 * every entry and hook, so the Logs page shows it as one problem.
	 *
	 * @since 1.7.0
	 *
	 * @param string                            $hook       The action or filter.
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Throwable                         $e          What it threw.
	 *
	 * @return void
	 */
	private static function log_addon_failure( string $hook, $submission, Throwable $e ): void {
		Epicformbuilder_Services_Logger::error(
			'epicforms_spam_addon_failed',
			$e->getMessage(),
			[
				'hook'       => $hook,
				'submission' => $submission->uid,
				'exception'  => get_class( $e ),
				'file'       => $e->getFile(),
				'line'       => $e->getLine(),
			]
		);
	}

	/**
	 * Deletes the entry's uploaded files and returns the ones still stored.
	 *
	 * Starts from every file the entry refers to; core deletes its own File
	 * field's files through their storage backend (a listener at priority 5,
	 * Epicformbuilder_Services_Files::files_kept()), and an add-on with its
	 * own upload field deletes those.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       Form at the submission's revision.
	 *
	 * @return string[] Names of the files still in storage.
	 */
	private static function remove_files( $submission, $form ): array {
		$found = self::files( $submission, $form );

		if ( [] === $found ) {
			return [];
		}

		try {
			/**
			 * Filters the uploaded files still in storage for a submission that
			 * is about to be deleted for good (a spam entry being deleted or
			 * purged).
			 *
			 * Core passes every file it can see, grouped by field id, and
			 * deletes its own File field's files first (priority 5, through
			 * each file's storage backend). An add-on with its own upload field
			 * deletes the files of the fields it handles and removes those
			 * fields from the array (or leaves only the names it could not
			 * delete). If anything is left, the submission is kept and the
			 * dashboard says its files couldn't be removed.
			 *
			 * @since 1.2.0
			 *
			 * @param array<string, string[]>           $kept       field_id => file names still stored.
			 * @param Epicformbuilder_Models_Submission $submission The submission (its json still holds the file locators).
			 * @param Epicformbuilder_Models_Form       $form       Form at the submission's revision, or a No_Form.
			 */
			$kept = apply_filters( 'epicforms_submission_files_kept', $found, $submission, $form );
		} catch ( Throwable $e ) {
			self::log_addon_failure( 'epicforms_submission_files_kept', $submission, $e );

			$kept = $found;
		}

		$names = [];

		foreach ( is_array( $kept ) ? $kept : [] as $list ) {
			foreach ( (array) $list as $name ) {
				if ( is_scalar( $name ) && '' !== (string) $name ) {
					$names[] = (string) $name;
				}
			}
		}

		return array_values( array_unique( $names ) );
	}

	/**
	 * Every uploaded file an entry refers to, by field id.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       Form at the submission's revision.
	 *
	 * @return array<string, string[]>
	 */
	private static function files( $submission, $form ): array {
		$json  = is_array( $submission->json ) ? $submission->json : [];
		$files = [];

		if ( ! isset( $form->json->steps ) ) {
			// Without the form version the fields are unknown: anything
			// shaped like an upload counts, so nothing is lost silently.
			foreach ( $json as $field_id => $value ) {
				$names = self::file_names( $value );

				if ( [] !== $names ) {
					$files[ (string) $field_id ] = $names;
				}
			}

			return $files;
		}

		foreach ( $form->json->steps as $step ) {
			foreach ( (array) ( $step->fields ?? [] ) as $field ) {
				if ( empty( $json[ $field->id ] )
					|| Epicformbuilder_Privacy_Classifier::CATEGORY_FILE !== Epicformbuilder_Privacy_Classifier::categorize( (string) $field->component ) ) {
					continue;
				}

				$names = self::file_names( $json[ $field->id ] );

				$files[ (string) $field->id ] = [] !== $names ? $names : [ (string) ( $field->label ?? $field->id ) ];
			}
		}

		return $files;
	}

	/**
	 * Names of the uploads in a field value: a list of File items (`id`,
	 * `name`), or an add-on's items or single item carrying a `url`.
	 *
	 * @param mixed $value Stored value.
	 *
	 * @return string[]
	 */
	private static function file_names( $value ): array {
		if ( is_array( $value ) && ( isset( $value['url'] ) || isset( $value['id'] ) ) ) {
			$value = [ $value ];
		}

		if ( ! is_array( $value ) ) {
			return [];
		}

		$names = [];

		foreach ( $value as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$ref = ! empty( $item['id'] ) && is_scalar( $item['id'] ) ? (string) $item['id'] : ( ! empty( $item['url'] ) && is_string( $item['url'] ) ? $item['url'] : '' );

			if ( '' !== $ref ) {
				$names[] = ! empty( $item['name'] ) && is_string( $item['name'] ) ? $item['name'] : $ref;
			}
		}

		return $names;
	}

	/**
	 * The submissions repository.
	 *
	 * @return Epicformbuilder_Repositories_Submissions
	 */
	private static function submissions(): Epicformbuilder_Repositories_Submissions {
		return new Epicformbuilder_Repositories_Submissions( new Epicformbuilder_Factories_Form(), new Epicformbuilder_Factories_Submission() );
	}

	/**
	 * The error for an unknown entry.
	 *
	 * @return WP_Error
	 */
	private static function not_found(): WP_Error {
		return new WP_Error( 'epicforms_submission_not_found', __( 'This entry no longer exists.', 'epicforms' ), [ 'status' => 404 ] );
	}
}
