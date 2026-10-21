<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-models-form-payload.php';

require_once __DIR__ . '/json/class-epicformbuilder-models-form-json-step.php';
require_once __DIR__ . '/json/class-epicformbuilder-models-form-json-action.php';
require_once __DIR__ . '/json/class-epicformbuilder-models-form-json-logic.php';

class Epicformbuilder_Models_Form_Json implements Epicformbuilder_Models_Form_Payload {

	public string $id;

	public string $title;

	public string $description;

	/** @var Epicformbuilder_Models_Form_Json_Step[] */
	public array $steps = [];

	/** @var Epicformbuilder_Models_Form_Json_Action[] */
	public array $actions = [];

	/** @var Epicformbuilder_Form_Json_Logic_Model[]  */
	public array $logic = [];

	/**
	 * Unix timestamp of the currently published revision, set only by the
	 * draft view (Epicformbuilder_Views_Json_Form_Draft) when a draft has a
	 * published counterpart. Declared here so that assignment doesn't create
	 * a dynamic property (deprecated since PHP 8.2).
	 *
	 * @var int|null
	 */
	public ?int $published = null;

	public function __construct() {
		$this->steps = [
			new Epicformbuilder_Models_Form_Json_Step(),
		];
	}
}
