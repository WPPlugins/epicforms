<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-privacy-classifier.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-response-trait.php';

/**
 * Exports the personal data EpicForms holds for one email address.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/privacy
 */
class Epicformbuilder_Privacy_Exporter {

	use Epicformbuilder_Views_Json_Response_Trait;

	/**
	 * Submissions per page.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	public const PAGE_SIZE = 50;

	/**
	 * The export group every submission item belongs to.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public const GROUP_ID = 'epicforms-submissions';

	/**
	 * Exports one page of submissions.
	 *
	 * Unlike the eraser, this does not mutate anything, so ordinary offset
	 * pagination is correct here (spec 5.2).
	 *
	 * @since 1.0.0
	 *
	 * @param string $email Data subject's address.
	 * @param int    $page  1-based page number.
	 *
	 * @since 1.6.0 WP_Error when the owner is unknown.
	 *
	 * @return array|WP_Error [ 'data' => array, 'done' => bool ]
	 */
	public static function export( string $email, int $page = 1 ) {
		if ( ! Epicformbuilder_Owner::known() ) {
			return Epicformbuilder_Privacy::owner_unknown();
		}

		$page   = max( 1, $page );
		$offset = ( $page - 1 ) * self::PAGE_SIZE;

		$repository = new Epicformbuilder_Repositories_Submissions(
			new Epicformbuilder_Factories_Form(),
			new Epicformbuilder_Factories_Submission()
		);

		$scanned = null;

		try {
			$found = $repository->find_by_email( $email, self::PAGE_SIZE, $offset, $scanned );
		} catch ( Exception $e ) {
			return [
				'data' => [],
				'done' => true,
			];
		}

		$exporter = new self();
		$data     = [];
		$skipped  = 0;

		foreach ( $found as $entry ) {
			$item = $exporter->item( $entry['form'], $entry['submission'] );

			if ( [] === $item ) {
				++$skipped;

				continue;
			}

			$data[] = $item;
		}

		if ( $skipped > 0 ) {
			// item() silently returns [] for a submission whose form
			// revision is missing (spec 5.5): correct while eraser and
			// exporter disagreed about who reports it, but a data subject
			// receiving an export with rows quietly missing and no trace of
			// them is silent under-disclosure. The eraser already reports
			// this same row via items_retained + a message; the export must
			// say so too, not vanish it.
			$data[] = [
				'group_id'    => self::GROUP_ID,
				'group_label' => __( 'Form Submissions', 'epicforms' ),
				'item_id'     => 'epicforms-submissions-incomplete-page-' . $page,
				'data'        => [
					[
						'name'  => __( 'Notice', 'epicforms' ),
						'value' => sprintf(
							/* translators: %d: number of submissions that could not be read. */
							_n(
								'%d submission could not be read and is missing from this export. This export may be incomplete.',
								'%d submissions could not be read and are missing from this export. This export may be incomplete.',
								$skipped,
								'epicforms'
							),
							$skipped
						),
					],
				],
			];
		}

		return [
			'data' => $data,
			// Page on rows SCANNED, never on rows returned. The repository's
			// LIMIT applies before it verifies that the address really sits
			// in an identity field, so a full page of 50 candidate rows can
			// verify down to 3 — and stopping there would truncate the one
			// document the data subject actually receives.
			'done' => (int) $scanned < self::PAGE_SIZE,
		];
	}

	/**
	 * Reads the form's title defensively.
	 *
	 * `Epicformbuilder_Models_Form_Json::$title` is a typed, uninitialized
	 * property when a stored revision's JSON has no `title` key (older
	 * revisions predate the field, or it was stripped some other way).
	 * `isset()` is the correct guard: unlike most properties, PHP reports an
	 * uninitialized typed property as unset even though the class declares
	 * it, so `isset( $form->json->title )` is false without ever touching
	 * the property and triggering the "must not be accessed before
	 * initialization" fatal.
	 *
	 * @since 1.0.0
	 *
	 * @param Epicformbuilder_Models_Forms $form Form at the submission's revision.
	 *
	 * @return string Form title, or a fallback that still identifies the form.
	 */
	private function form_title( Epicformbuilder_Models_Forms $form ): string {
		if ( isset( $form->json->title ) && '' !== $form->json->title ) {
			return $form->json->title;
		}

		// Fall back to the form's uid: it is always populated (the
		// repository/factory require it to hydrate a form at all) and, unlike
		// a generic placeholder, still lets the data subject or site owner
		// correlate the row with a specific form.
		return $form->uid;
	}

	/**
	 * Builds one export item from a submission.
	 *
	 * @since 1.0.0
	 *
	 * @param Epicformbuilder_Models_Forms      $form       Form at the submission's revision.
	 * @param Epicformbuilder_Models_Submission $submission Submission to export.
	 *
	 * @return array Export item, or [] when the form revision is unavailable.
	 */
	private function item( Epicformbuilder_Models_Forms $form, Epicformbuilder_Models_Submission $submission ): array {
		if ( $form instanceof Epicformbuilder_Models_No_Form ) {
			// Without the field definitions we cannot know which values are
			// safe to disclose. Fail closed (spec 5.5).
			return [];
		}

		$data = [
			[
				// Spec 4: without the form name, a data subject on a
				// multi-form site has no way to tell which submission
				// belongs to which form.
				'name'  => __( 'Form', 'epicforms' ),
				'value' => $this->form_title( $form ),
			],
			[
				'name'  => __( 'Submission ID', 'epicforms' ),
				'value' => $submission->uid,
			],
			[
				'name'  => __( 'Submitted', 'epicforms' ),
				'value' => $submission->created_utc->format( DATE_ATOM ),
			],
		];

		foreach ( $form->json->steps as $step ) {
			foreach ( $step->fields as $field ) {
				$category = Epicformbuilder_Privacy_Classifier::categorize( $field->component );

				if ( Epicformbuilder_Privacy_Classifier::CATEGORY_LAYOUT === $category ) {
					continue;
				}

				if ( ! array_key_exists( $field->id, $submission->json ) ) {
					continue;
				}

				$value = $this->response_value( $field, $submission->json[ $field->id ] );

				$data[] = [
					'name'  => $field->label,
					'value' => is_scalar( $value ) ? (string) $value : wp_json_encode( $value ),
				];
			}
		}

		/**
		 * Filters the exported items for one submission.
		 *
		 * Addons append their own [ 'name', 'value' ] pairs for data they
		 * hold about this submission. Core resolves which submissions belong
		 * to the data subject; addons only decide what they hold about one.
		 *
		 * @since 1.0.0
		 *
		 * @param array                             $data       Export items so far.
		 * @param Epicformbuilder_Models_Submission $submission Submission being exported.
		 * @param Epicformbuilder_Models_Form       $form       Form at the submission's revision.
		 */
		$data = (array) apply_filters( 'epicforms_privacy_export_submission', $data, $submission, $form );

		return [
			'group_id'    => self::GROUP_ID,
			'group_label' => __( 'Form Submissions', 'epicforms' ),
			'item_id'     => 'epicforms-submission-' . $submission->uid,
			'data'        => $data,
		];
	}
}
