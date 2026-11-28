<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../../services/class-epicformbuilder-services-spam-folder.php';
require_once __DIR__ . '/../../services/class-epicformbuilder-services-captcha.php';
require_once __DIR__ . '/../../services/class-epicformbuilder-services-action-log.php';
require_once __DIR__ . '/../../services/class-epicformbuilder-services-files.php';

/**
 * @property $submission_with_forms
 * @property $response
 */
trait Epicformbuilder_Response_Trait {

	public function response() {

		// A locked entry (epicforms_submission_locked) is shown without its answers.
		$stored     = $this->response['submission'];
		$submission = Epicformbuilder_Services_Submission_Lock::guard( $stored );
		$locked     = Epicformbuilder_Services_Submission_Lock::was_locked( $stored, $submission );
		$form       = $this->response['form'];

		/** @var Epicformbuilder_Models_Form_Json_Field[] $fields */
		$fields = array_reduce(
			$form->json->steps,
			function ( array $acc, Epicformbuilder_Models_Form_Json_Step $step ) use ( $submission ) {
				/** @var Epicformbuilder_Models_Form_Json_Field[] $fields */
				$fields = array_reduce(
					$step->fields,
					function ( array $acc, Epicformbuilder_Models_Form_Json_Field $f ) {
						$acc[ $f->id ] = $f;
						return $acc;
					},
					[]
				);

				$layout = $step->layout;

				usort(
					$layout,
					fn( Epicformbuilder_Models_Form_Json_Layout $a, Epicformbuilder_Models_Form_Json_Layout $b ) => $a->y - $b->y
				);

				return array_reduce(
					$layout,
					function ( array $acc, Epicformbuilder_Models_Form_Json_Layout $l ) use ( $fields, $submission ) {

						$value = $submission->json[ $l->i ] ?? '';

						$data = [
							'id'        => $fields[ $l->i ]->id,
							'component' => $fields[ $l->i ]->component,
							'label'     => $fields[ $l->i ]->label,
							'required'  => $fields[ $l->i ]->required,
							'tag'       => $fields[ $l->i ]->tag,
							'options'   => $fields[ $l->i ]->options ?? [],
							'value'     => $value,
						];

						if ( in_array( $fields[ $l->i ]->component, [ 'Date', 'Time' ], true ) ) {
							$data['format'] = $fields[ $l->i ]->format;
						}

						if ( in_array( $fields[ $l->i ]->component, [ 'PriceCustom' ], true ) ) {
							$data['currency'] = $fields[ $l->i ]->currency;
						}

						// Tells the dashboard whether the answer is rich text or
						// plain textarea input, so only the former is rendered as
						// markup.
						if ( 'Paragraph' === $fields[ $l->i ]->component ) {
							$data['showRich'] = $fields[ $l->i ]->show_rich ?? true;
						}

						// Each uploaded file with the administrators' download link (since 1.2.0).
						if ( Epicformbuilder_Models_Form_Json_Field::TYPE_FILE === $fields[ $l->i ]->component ) {
							$data['value'] = Epicformbuilder_Services_Files::with_links( $value, (string) $submission->uid, (string) $l->i );
						}

						$acc[ $l->i ] = $data;
						return $acc;
					},
					$acc
				);
			},
			[]
		);

		return [
			'uid'           => $submission->uid,
			'form'          => [
				'id'          => $form->uid,
				'title'       => $form->json->title,
				'description' => $form->json->description,
			],
			'fields'        => $fields,
			'blurred'       => $locked,
			'createdUTC'    => $submission->created_utc->getTimestamp(),
			'viewedUTC'     => $submission->viewed_utc ? $submission->viewed_utc->getTimestamp() : null,
			// Since 1.2.0: null in the inbox; reason, time and files warning in the spam folder.
			'spam'          => Epicformbuilder_Services_Spam_Folder::describe( $submission ),
			// Since 1.2.0: for an inbox entry whose captcha couldn't be checked, which provider.
			'unchecked'     => null !== $submission->captcha_unchecked && ! $submission->is_spam()
				? Epicformbuilder_Services_Captcha::unchecked_note( $submission->captcha_unchecked )
				: null,
			// Whether Mark as spam is offered: an inbox entry with no payment.
			'canMarkSpam'   => ! $submission->is_spam()
				&& Epicformbuilder_Repositories_Submissions::spam_columns_exist()
				&& ! Epicformbuilder_Services_Spam_Verdict::holds_payment( $submission, $form ),
			// Since 1.2.0: what happened to each email (and add-on action), or
			// null when nothing was recorded (entries from before 1.2.0).
			'actionLog'     => Epicformbuilder_Services_Action_Log::describe( $submission ),
			// Since 1.3.0: the WordPress account that sent the entry, or null for a guest or a removed account.
			'submittedBy'   => $this->submitted_by( $submission ),
			// Since 1.3.0: an entry accepted past the form's entry limit (or, since
			// 1.5.0, marked over an add-on's limit); `overLimitPaid` when it holds a payment.
			'overLimit'     => null !== $submission->over_limit_utc,
			'overLimitPaid' => null !== $submission->over_limit_utc && Epicformbuilder_Services_Spam_Verdict::holds_payment( $stored, $form ),
		];
	}

	/**
	 * The WordPress account that sent an entry.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The entry.
	 *
	 * @return array|null { id, name, url }, or null when a guest sent it or the account is gone.
	 */
	private function submitted_by( Epicformbuilder_Models_Submission $submission ): ?array {
		if ( empty( $submission->user_id ) ) {
			return null;
		}

		$user = get_userdata( (int) $submission->user_id );
		if ( ! $user ) {
			return null;
		}

		return [
			'id'   => (int) $user->ID,
			'name' => $user->display_name,
			'url'  => get_edit_user_link( (int) $user->ID ),
		];
	}

	/**
	 * The entries grouped by day, locked ones without their answers.
	 *
	 * @return array
	 */
	public function dated_response_list(): array {

		$date      = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
		$today     = $date->format( 'j M Y' );
		$yesterday = $date->sub( new DateInterval( 'P1D' ) )->format( 'j M Y' );

		return array_reduce(
			$this->submission_with_forms,
			function ( $acc, $rsp ) use ( $today, $yesterday ) {

				$submission = Epicformbuilder_Services_Submission_Lock::guard( $rsp['submission'] );
				$locked     = Epicformbuilder_Services_Submission_Lock::was_locked( $rsp['submission'], $submission );
				$form       = $rsp['form'];

				$key = $submission->created_utc->format( 'j M Y' );
				$day = $today === $key
					? 'today'
					: (
					$yesterday === $key
						? 'yesterday'
						: $submission->created_utc->format( 'l' )
					);
				$key = "{$day} {$key}";

				$fields = array_reduce(
					$form->json->steps,
					function ( array $acc, Epicformbuilder_Models_Form_Json_Step $step ) use ( $submission ) {
						return array_reduce(
							$step->fields,
							function ( $acc, $field ) use ( $submission ) {
								$value = $submission->json[ $field['id'] ] ?? '';

								$data = [
									'id'        => $field['id'],
									'component' => $field['component'],
									'options'   => $field['options'] ?? [],
									'value'     => $value,
								];

								if ( in_array( $field['component'], [ 'Date', 'Time' ], true ) ) {
									$data['format'] = $field['format'];
								}

								$acc[ $field['id'] ] = $data;
								return $acc;
							},
							$acc
						);
					},
					[]
				);

				$output = [
					'uid'        => $submission->uid,
					'form'       => [
						'title'       => $form->json->title,
						'description' => $form->json->description,
					],
					'fields'     => $fields,
					'blurred'    => $locked,
					'createdUTC' => $submission->created_utc->getTimestamp(),
					'viewedUTC'  => $submission->viewed_utc ? $submission->viewed_utc->getTimestamp() : null,
				];

				$acc[ $key ][] = $output;

				return $acc;
			},
			[]
		);
	}
}
