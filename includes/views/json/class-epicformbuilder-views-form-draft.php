<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../../models/form/json/class-epicformbuilder-models-form-json-tracking.php';
require_once __DIR__ . '/../../models/form/json/class-epicformbuilder-models-form-json-availability.php';

class Epicformbuilder_Views_Json_Form_Draft implements JsonSerializable {

	/** @var Epicformbuilder_Models_Form_Draft|Epicformbuilder_Models_No_Form */
	private Epicformbuilder_Models_Forms $form;

	/**
	 * Whether the draft differs from the published form; left out of the output when null.
	 *
	 * @var bool|null
	 */
	private ?bool $unpublished_changes;

	/**
	 * The draft view.
	 *
	 * @param Epicformbuilder_Models_Forms $form                The stored draft, or a No_Form.
	 * @param bool|null                    $unpublished_changes Whether it differs from the published form; null leaves the key out.
	 */
	public function __construct( Epicformbuilder_Models_Forms $form, ?bool $unpublished_changes = null ) {
		$this->form                = $form;
		$this->unpublished_changes = $unpublished_changes;
	}

	/**
	 * Serialize only the form draft data
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		$output = [
			'id'           => $this->form->uid,
			'title'        => '',
			'description'  => '',
			'steps'        => [
				[
					'title'       => 'Step 1. Title.',
					'description' => 'Step 1. Description.',
					'fields'      => [],
					'layout'      => [],
				],
			],
			'actions'      => [],
			'logic'        => [],
			'tracking'     => Epicformbuilder_Models_Form_Json_Tracking::DEFAULTS,
			'availability' => Epicformbuilder_Models_Form_Json_Availability::DEFAULTS,
		];
		if ( Epicformbuilder_Models_No_Form::class !== get_class( $this->form ) ) {
			$output = $this->form->json;
			if ( $this->form->published ) {
				$output->published = $this->form->published->getTimestamp();
			}
		}
		$output = (array) $output;
		if ( null !== $this->unpublished_changes ) {
			$output['unpublishedChanges'] = $this->unpublished_changes;
		}
		return $output;
	}
}
