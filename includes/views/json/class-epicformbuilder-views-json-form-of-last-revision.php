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

	/**
	 * The form's published standalone page, or ''.
	 *
	 * @var string
	 */
	private string $page_link;

	/**
	 * The view of one form.
	 *
	 * @since 1.7.0 Takes `$page_link`.
	 *
	 * @param Epicformbuilder_Models_Forms $form      The last published revision, or a No_Form.
	 * @param Epicformbuilder_Models_Forms $draft     The draft.
	 * @param string                       $page_link The published standalone page's link, or ''.
	 */
	public function __construct( Epicformbuilder_Models_Forms $form, Epicformbuilder_Models_Forms $draft, string $page_link = '' ) {
		$this->form      = $form;
		$this->draft     = $draft;
		$this->page_link = $page_link;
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

			// Since 1.7.0: when the form was last published, as the forms list says it.
			$output['publishedUTC'] = $this->form->created_utc->getTimestamp();
		}

		if ( '' !== $this->page_link ) {
			$output['pageLink'] = $this->page_link;
		}

		return $output;
	}
}
