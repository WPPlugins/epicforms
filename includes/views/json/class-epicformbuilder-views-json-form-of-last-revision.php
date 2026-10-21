<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Epicformbuilder_Views_Json_Form_Of_Last_Revision implements JsonSerializable {

	/** @var Epicformbuilder_Models_Form|Epicformbuilder_Models_No_Form */
	private Epicformbuilder_Models_Forms $form;

	/** @var Epicformbuilder_Models_Form_Draft|Epicformbuilder_Models_No_Form */
	private Epicformbuilder_Models_Forms $draft;

	public function __construct( Epicformbuilder_Models_Forms $form, Epicformbuilder_Models_Forms $draft ) {
		$this->form  = $form;
		$this->draft = $draft;
	}

	/**
	 * Serialize only the form data of the last revision
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		$output = [
			'uid'         => $this->draft->uid,
			'title'       => $this->draft->json->title,
			'description' => $this->draft->json->description,
			'draft'       => [
				'createdUTC' => $this->draft->created_utc->getTimestamp(),
				'updatedUTC' => $this->draft->updated_utc->getTimestamp(),
			],
		];

		if ( Epicformbuilder_Models_No_Form::class !== get_class( $this->form ) ) {
			$output['form'] = [
				'json'       => $this->form->json,
				'createdUTC' => $this->form->created_utc->getTimestamp(),
				'updatedUTC' => $this->form->updated_utc->getTimestamp(),
			];
		}

		return $output;
	}
}
