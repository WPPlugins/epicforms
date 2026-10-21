<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @property $submission_with_forms
 * @property $response
 */
trait Epicformbuilder_Response_Trait {

	public function response() {

		$submission = $this->response['submission'];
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

						$acc[ $l->i ] = $data;
						return $acc;
					},
					$acc
				);
			},
			[]
		);

		return [
			'uid'        => $submission->uid,
			'form'       => [
				'id'          => $form->uid,
				'title'       => $form->json->title,
				'description' => $form->json->description,
			],
			'fields'     => $fields,
			'blurred'    => false,
			'createdUTC' => $submission->created_utc->getTimestamp(),
			'viewedUTC'  => $submission->viewed_utc ? $submission->viewed_utc->getTimestamp() : null,
		];
	}

	public function dated_response_list() : array {

		$date      = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
		$today     = $date->format( 'j M Y' );
		$yesterday = $date->sub( new DateInterval( 'P1D' ) )->format( 'j M Y' );

		return array_reduce(
			$this->submission_with_forms,
			function( $acc, $rsp ) use ( $today, $yesterday ) {

				$submission = $rsp['submission'];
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
					'blurred'    => false,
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
