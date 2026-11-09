<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-models-form-payload.php';

require_once __DIR__ . '/json/class-epicformbuilder-models-form-json-step.php';
require_once __DIR__ . '/json/class-epicformbuilder-models-form-json-action.php';
require_once __DIR__ . '/json/class-epicformbuilder-models-form-json-logic.php';
require_once __DIR__ . '/json/class-epicformbuilder-models-form-json-pinned.php';
require_once __DIR__ . '/json/class-epicformbuilder-models-form-json-tracking.php';

/**
 * A form's JSON body: steps, actions, logic, form-level pinned components
 * and conversion tracking settings.
 */
class Epicformbuilder_Models_Form_Json implements Epicformbuilder_Models_Form_Payload, JsonSerializable {

	public string $id;

	public string $title;

	public string $description;

	/** @var Epicformbuilder_Models_Form_Json_Step[] */
	public array $steps = [];

	/** @var Epicformbuilder_Models_Form_Json_Action[] */
	public array $actions = [];

	/**
	 * Opaque add-on rules, one entry per `target` (see the builder's with_logic()).
	 *
	 * @var array<int, array<string, mixed>>
	 */
	public array $logic = [];

	/**
	 * Form-level components rendered outside the step grid, on every step.
	 *
	 * @var Epicformbuilder_Models_Form_Json_Pinned[]
	 */
	public array $pinned = [];

	/**
	 * Conversion tracking settings (see Epicformbuilder_Models_Form_Json_Tracking).
	 * A form saved without them gets the defaults.
	 *
	 * @since 1.2.0
	 *
	 * @var array{dataLayer: bool, gtag: bool, metaPixel: bool, event: string}
	 */
	public array $tracking = Epicformbuilder_Models_Form_Json_Tracking::DEFAULTS;

	/**
	 * Unix timestamp of the currently published revision, set only by the
	 * draft view (Epicformbuilder_Views_Json_Form_Draft) when a draft has a
	 * published counterpart. Declared here so that assignment doesn't create
	 * a dynamic property (deprecated since PHP 8.2).
	 *
	 * @var int|null
	 */
	public ?int $published = null;

	/**
	 * The stored/public shape: every public property, except an empty `pinned`.
	 * Core 1.0.0/1.0.1 throw on a top-level key they don't declare, so leaving
	 * an unused `pinned` out keeps forms loadable after a rollback.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		$data = get_object_vars( $this );

		if ( empty( $this->pinned ) ) {
			unset( $data['pinned'] );
		}

		return $data;
	}

	public function __construct() {
		$this->steps = [
			new Epicformbuilder_Models_Form_Json_Step(),
		];
	}
}
