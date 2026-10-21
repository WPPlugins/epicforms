<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-privacy-classifier.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-exports.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-submission-merge.php';

/**
 * Erases the personal data EpicForms holds for one email address.
 *
 * Erasure anonymizes in place rather than deleting rows, so daily
 * statistics, monthly serial numbering and payment reconciliation survive
 * while the data subject stops being identifiable.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/privacy
 */
class Epicformbuilder_Privacy_Eraser {

	/**
	 * Rows the SQL prefilter scans per round.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	public const PAGE_SIZE = 50;

	/**
	 * Upper bound on rounds scanned within one call, and on calls for one
	 * address.
	 *
	 * A round steps past rows it could not act on (see erase()), so a
	 * pathological run of unerasable rows cannot loop forever within a
	 * single call. It also still guards $page: without it, a submission
	 * that cannot be anonymized would be found again on every call and
	 * WordPress would loop forever.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	public const MAX_ITERATIONS = 200;

	/**
	 * Rows anonymized before a call hands control back to WordPress.
	 *
	 * Bounds one request's runtime without risking a livelock: stamped rows
	 * drop out of the result set, so the next call re-walks only the
	 * (bounded) unactionable prefix and is guaranteed to advance. A round
	 * cap alone cannot safely play this role — WordPress hands erase()
	 * only $page and a re-called eraser restarts scanning at offset 0, so a
	 * small round cap would have every call re-walk the same unactionable
	 * prefix and never reach real matches behind it.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	public const STAMP_BUDGET = 500;

	/**
	 * Erases every submission it can reach for one address in a single call.
	 *
	 * $page is deliberately not turned into a SQL offset for rows this
	 * method erases. Anonymizing a submission stops it matching, so the
	 * result set shrinks as work proceeds; paging with OFFSET over a
	 * shrinking set skips rows and leaves personal data behind while
	 * reporting success (spec 5.2).
	 *
	 * Two kinds of row never drop out of find_by_email()'s result set on
	 * their own, because the eraser never acts on them:
	 * - rows the SQL prefilter scans but stage-two verification rejects
	 *   (the address appears in the JSON, but not in an identity field);
	 * - rows retained rather than stamped (e.g. a missing form revision).
	 *
	 * Left unhandled, a full page of either kind would permanently occupy
	 * the scan window and hide any real match sorted behind it: the loop
	 * would see an empty $found list, or a batch that made no progress,
	 * and report done => true while real matches behind the decoys were
	 * never touched. This method therefore keeps an internal offset and
	 * advances it, within this one call, by exactly the rows it could not
	 * act on — never by rows it erased, since those already stop matching
	 * by themselves.
	 *
	 * @since 1.0.0
	 *
	 * @param string $email Data subject's address.
	 * @param int    $page  WordPress's batch counter, used only as a guard.
	 *
	 * @return array [ 'items_removed', 'items_retained', 'messages', 'done' ]
	 */
	public static function erase( string $email, int $page = 1 ): array {
		$result = [
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => [],
			'done'           => true,
		];

		if ( $page > self::MAX_ITERATIONS ) {
			$result['items_retained'] = true;
			$result['messages'][]     = __(
				'Epic Forms stopped erasing after too many batches. Some submissions could not be anonymized and still hold personal data.',
				'epicforms'
			);

			return $result;
		}

		/*
		 * anonymize() writes `anonymized_utc = COALESCE(anonymized_utc, ...)`,
		 * so erasure genuinely cannot work on a site that has not yet run the
		 * migration adding that column (docs/migrations.md: a release must
		 * still work correctly on the old schema, since there is no
		 * guarantee any admin page load -- or `wp epicforms migrate` -- has
		 * ever triggered the migration runner). Ask before starting, rather
		 * than discovering it mid-loop through a failed write on every row,
		 * and fail closed: report the data as retained rather than claim an
		 * erasure that did not happen.
		 */
		if ( ! Epicformbuilder_Repositories_Submissions::anonymized_column_exists() ) {
			$result['items_retained'] = true;
			$result['messages'][]     = __(
				'Epic Forms needs a database update before it can erase submissions. Visit any WordPress admin page, or run `wp epicforms migrate`, then run this request again.',
				'epicforms'
			);

			return $result;
		}

		$submissions = new Epicformbuilder_Repositories_Submissions(
			new Epicformbuilder_Factories_Form(),
			new Epicformbuilder_Factories_Submission()
		);

		$exports = new Epicformbuilder_Repositories_Exports();

		$offset              = 0;
		$rounds              = 0;
		$scanned             = 0;
		$stamped_total       = 0;
		$stall_message_added = false;
		$budget_exhausted    = false;

		do {
			$scanned = 0;

			try {
				$found = $submissions->find_by_email( $email, self::PAGE_SIZE, $offset, $scanned );
			} catch ( Exception $e ) {
				$result['items_retained'] = true;
				$result['messages'][]     = __( 'Epic Forms could not read its submissions to erase them.', 'epicforms' );

				return $result;
			}

			// Rows the SQL scanned but stage-two verification rejected: not
			// ours to erase, and they never disappear on their own, so we
			// must step over them or they would permanently hide whatever
			// sorts after them.
			$skipped        = $scanned - count( $found );
			$round_progress = false;

			foreach ( $found as $entry ) {
				$outcome = self::erase_one( $entry['form'], $entry['submission'], $submissions, $exports );

				$result['items_removed']  = $result['items_removed'] || $outcome['items_removed'];
				$result['items_retained'] = $result['items_retained'] || $outcome['items_retained'];
				$result['messages']       = array_merge( $result['messages'], $outcome['messages'] );

				if ( $outcome['stamped'] ) {
					$round_progress = true;
					++$stamped_total;
				} else {
					// Retained (e.g. missing form revision) or failed to
					// write. Also permanent, so also step over it.
					++$skipped;
				}
			}

			// A round that found rows but stamped none of them would be
			// found again, untouched, once we step past it for the next
			// round — record that personal data is still sitting there.
			// Only added once per call: a long decoy or orphan run would
			// otherwise repeat the identical message every round.
			if ( [] !== $found && ! $round_progress && ! $stall_message_added ) {
				$result['items_retained'] = true;
				$result['messages'][]     = __(
					'Epic Forms could not anonymize some submissions. They still hold personal data.',
					'epicforms'
				);
				$stall_message_added      = true;
			}

			$offset += $skipped;
			++$rounds;

			if ( $stamped_total >= self::STAMP_BUDGET ) {
				// Real work got done this call; the rows it stamped have
				// already dropped out of find_by_email()'s result set, so
				// handing control back to WordPress guarantees the next
				// call makes further progress rather than re-scanning them.
				$budget_exhausted = true;

				break;
			}
		} while ( self::PAGE_SIZE === $scanned && $rounds < self::MAX_ITERATIONS );

		if ( $budget_exhausted ) {
			$result['done'] = false;

			return $result;
		}

		// The loop above only stops with a full last scan once $rounds hit
		// MAX_ITERATIONS: the scan is not converging within this call.
		if ( self::PAGE_SIZE === $scanned && $rounds >= self::MAX_ITERATIONS ) {
			if ( $stamped_total > 0 ) {
				// This call still stamped rows before the cap; those have
				// already dropped out, so another call is guaranteed to
				// make progress. Ask for one instead of reporting the
				// erasure finished while erasable data remains.
				$result['done'] = false;

				return $result;
			}

			// Nothing this call touched could be stamped at all: retrying
			// would just re-scan the same unactionable prefix. WordPress
			// must not be asked to call again into a loop that never
			// finishes, so this is reported done despite retaining data.
			$result['items_retained'] = true;
			$result['messages'][]     = __(
				'Epic Forms stopped erasing after too many batches. Some submissions could not be anonymized and still hold personal data.',
				'epicforms'
			);

			return $result;
		}

		// find_by_email()'s own contract (see its doc comment) is that a
		// paginating caller decides "done" from $scanned, never from
		// count( $found ): stage-two verification can return fewer rows
		// than the SQL prefilter scanned, so a short $found list does not
		// mean nothing is left. The loop above keeps scanning within this
		// call until $scanned comes up short (or one of the early-return
		// branches above fires), so by the time we get here there is
		// nothing left for this address that this call has not already
		// accounted for.
		return $result;
	}

	/**
	 * Anonymizes a single submission.
	 *
	 * @since 1.0.0
	 *
	 * @param Epicformbuilder_Models_Forms             $form        Form at the submission's revision.
	 * @param Epicformbuilder_Models_Submission        $submission  Submission to erase.
	 * @param Epicformbuilder_Repositories_Submissions $submissions Submissions repository.
	 * @param Epicformbuilder_Repositories_Exports     $exports     Exports repository.
	 *
	 * @return array [ 'items_removed', 'items_retained', 'messages', 'stamped' ]
	 */
	private static function erase_one(
		Epicformbuilder_Models_Forms $form,
		Epicformbuilder_Models_Submission $submission,
		Epicformbuilder_Repositories_Submissions $submissions,
		Epicformbuilder_Repositories_Exports $exports
	): array {
		$outcome = [
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => [],
			'stamped'        => false,
		];

		if ( $form instanceof Epicformbuilder_Models_No_Form ) {
			// Without the field definitions we cannot tell a phone number
			// from a product choice. Retain and say so (spec 5.5).
			$outcome['items_retained'] = true;
			$outcome['messages'][]     = sprintf(
				/* translators: %s: submission identifier. */
				__( 'Epic Forms kept submission %s: the form version it was made against no longer exists, so its fields could not be identified.', 'epicforms' ),
				$submission->uid
			);

			return $outcome;
		}

		$json               = $submission->json;
		$unknown            = [];
		$retained_field_ids = [];
		$retained_names     = [];

		foreach ( $form->json->steps as $step ) {
			foreach ( $step->fields as $field ) {
				if ( ! array_key_exists( $field->id, $json ) ) {
					continue;
				}

				$category = Epicformbuilder_Privacy_Classifier::categorize( $field->component );

				if ( Epicformbuilder_Privacy_Classifier::CATEGORY_UNKNOWN === $category ) {
					$unknown[] = $field->component;

					continue;
				}

				if ( Epicformbuilder_Privacy_Classifier::CATEGORY_FILE === $category && ! empty( $json[ $field->id ] ) ) {
					// Core has no bucket credentials -- only the storage
					// addons do -- so the stored object itself is never
					// deleted here. Record it so the caller is told the
					// truth (spec 5.4) instead of a clean erasure that
					// isn't one.
					$retained_field_ids[] = $field->id;
					$names                = self::file_names( $json[ $field->id ] );
					$retained_names       = array_merge( $retained_names, [] !== $names ? $names : [ $field->label ] );
				}

				$json[ $field->id ] = Epicformbuilder_Privacy_Classifier::anonymize(
					$field->component,
					$json[ $field->id ]
				);
			}
		}

		$meta_key = Epicformbuilder_Services_Submission_Merge::META_KEY;

		if ( [] !== $retained_field_ids ) {
			// The sidecar is the only thing that still makes an undeleted
			// object findable, so it must survive for every field whose
			// file was retained above. Entries for fields with nothing left
			// to locate (removed from the form, or never had a locator) are
			// dropped -- the sidecar's presence must mean "still needs
			// cloud cleanup," nothing more.
			if ( isset( $json[ $meta_key ] ) ) {
				$json[ $meta_key ] = array_intersect_key( $json[ $meta_key ], array_flip( $retained_field_ids ) );

				if ( [] === $json[ $meta_key ] ) {
					unset( $json[ $meta_key ] );
				}
			}

			$outcome['items_retained'] = true;
			$outcome['messages'][]     = sprintf(
				/* translators: 1: submission identifier, 2: comma-separated file names. */
				__( 'Epic Forms could not delete the uploaded file(s) in submission %1$s from storage: %2$s. Delete them from the storage bucket, or with a storage addon.', 'epicforms' ),
				$submission->uid,
				implode( ', ', array_unique( $retained_names ) )
			);
		} else {
			// No CATEGORY_FILE field in this submission still holds
			// anything to locate: the sidecar would otherwise outlive the
			// data it exists to help erase. The addon filter below still
			// gets the pre-erasure locators: it is handed $submission,
			// whose ->json this local $json copy never overwrites.
			unset( $json[ $meta_key ] );
		}

		if ( [] !== $unknown ) {
			// An unclassified component is one whose addon we do not know.
			// Its value is left alone and reported rather than guessed at.
			$outcome['items_retained'] = true;
			$outcome['messages'][]     = sprintf(
				/* translators: 1: submission identifier, 2: comma-separated component names. */
				__( 'Epic Forms kept some values in submission %1$s because these field types have no privacy classification: %2$s.', 'epicforms' ),
				$submission->uid,
				implode( ', ', array_unique( $unknown ) )
			);
		}

		if ( ! $submissions->anonymize( $submission->uid, $json ) ) {
			$outcome['items_retained'] = true;
			$outcome['messages'][]     = sprintf(
				/* translators: %s: submission identifier. */
				__( 'Epic Forms could not anonymize submission %s.', 'epicforms' ),
				$submission->uid
			);

			return $outcome;
		}

		$outcome['items_removed'] = true;
		$outcome['stamped']       = true;

		$exports->invalidate_covering( $submission->form_uid, $submission->created_utc );

		/**
		 * Filters the erasure outcome for one submission.
		 *
		 * Addons remove or anonymize the data they hold about this
		 * submission and report what they kept. The array is WordPress's own
		 * eraser shape, so an addon's `items_retained` and `messages` reach
		 * the admin screen unchanged.
		 *
		 * Payment addons are expected to retain transaction records where
		 * tax or accounting law requires it (GDPR Art. 17(3)(b)) and to say
		 * so in a message.
		 *
		 * @since 1.0.0
		 *
		 * @param array                             $outcome    Erasure outcome so far.
		 * @param Epicformbuilder_Models_Submission $submission Submission being erased.
		 * @param Epicformbuilder_Models_Form       $form       Form at the submission's revision.
		 */
		$filtered = (array) apply_filters( 'epicforms_privacy_erase_submission', $outcome, $submission, $form );

		// An addon must not be able to un-stamp a row core already wrote.
		$filtered['stamped'] = true;

		return wp_parse_args( $filtered, $outcome );
	}

	/**
	 * Best-effort display names for a CATEGORY_FILE field's value, for the
	 * retained-file message only.
	 *
	 * Accepts either shape a file field's value takes in this plugin: a
	 * single item (`[ 'url' => ..., 'name' => ... ]`, as a SINGLE-type
	 * upload component would store it) or a list of them (as every
	 * shipping S3/R2/GCS field does, since they are all MULTI). Never
	 * throws on an unrecognised shape -- an unhelpful message is a much
	 * smaller problem than an eraser that fatals on odd data.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Field value as stored.
	 *
	 * @return string[] Names, best-effort.
	 */
	private static function file_names( $value ): array {
		if ( is_array( $value ) && ( isset( $value['url'] ) || isset( $value['name'] ) ) ) {
			$value = [ $value ];
		}

		if ( ! is_array( $value ) ) {
			return [];
		}

		$names = [];

		foreach ( $value as $item ) {
			if ( is_array( $item ) && ( ! empty( $item['name'] ) || ! empty( $item['url'] ) ) ) {
				$names[] = (string) ( $item['name'] ?? $item['url'] );
			}
		}

		return $names;
	}
}
