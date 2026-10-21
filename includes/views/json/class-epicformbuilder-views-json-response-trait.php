<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Epicformbuilder_Views_Json_Response_Trait {

	public function response_value( Epicformbuilder_Models_Form_Json_Field $field, $value ) {
		switch ( $field->component ) {
			case Epicformbuilder_Models_Form_Json_Field::TYPE_DATE:
				return ! empty( $value )
					? strtotime( str_pad( $value['year'], 4, '20', STR_PAD_LEFT ) . "/{$value['month']}/{$value['day']}" ) ?? ''
					: '';
			case Epicformbuilder_Models_Form_Json_Field::TYPE_CHECKBOX:
				return isset( $value['values'] )
					? array_map(
						function ( $idx ) use ( $field ) {
							return $field->options[ $idx - 1 ];
						},
						$value['values']
					)
					: [];
			default:
				return $value ?? '';
		}
	}

	/**
	 * Returns a list of submissions grouped by date.
	 *
	 * Groups submissions by day (today, yesterday, or weekday) and includes form and field data.
	 *
	 * @return array
	 */
	public function dated_list(): array {
		$date      = ( new DateTime( 'now', wp_timezone() ) );
		$today     = $date->format( 'j M Y' );
		$yesterday = $date->sub( new DateInterval( 'P1D' ) )->format( 'j M Y' );

		return array_reduce(
			$this->submissions_with_forms,
			function ( $acc, $rsp ) use ( $today, $yesterday ) {
				/**
				 * Description
				 *
				 * @var array $rsp
				 * @var Epicformbuilder_Models_Submission   $submission
				 * @var Epicformbuilder_Models_Form         $form
				 */
				$submission = $rsp['submission'];
				$form       = $rsp['form'];

				if ( null !== $submission->created_utc ) {
					$submission->created_utc->setTimezone( wp_timezone() );
				}
				if ( null !== $submission->viewed_utc ) {
					$submission->viewed_utc->setTimezone( wp_timezone() );
				}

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
					function ( $acc, Epicformbuilder_Models_Form_Json_Step $step ) use ( $submission ) {
						return array_reduce(
							$step->fields,
							function ( $acc, $field ) use ( $submission ) {
								$value = $submission->json[ $field->id ] ?? '';

								/** @var Epicformbuilder_Models_Form_Json_Field $field */
								$data = [
									'id'        => $field->id,
									'component' => $field->component,
									'options'   => $field->options ?? [],
									'currency'  => $field->currency ?? '',
									'value'     => $value,
								];

								if ( in_array( $field->component, [ Epicformbuilder_Models_Form_Json_Field::TYPE_DATE, Epicformbuilder_Models_Form_Json_Field::TYPE_TIME ], true ) ) {
									$data['format'] = $field->format;
								}

								// Tells the dashboard whether the answer is rich text or plain
								// textarea input. Only a rich answer is constrained by wp_kses on
								// the way in; a plain one is stored byte-identical and must be
								// rendered as text. The single-response view sends this too.
								if ( Epicformbuilder_Models_Form_Json_Field::TYPE_PARAGRAPH === $field->component ) {
									$data['showRich'] = $field->show_rich ?? true;
								}

								$acc[ $field->id ] = $data;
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
