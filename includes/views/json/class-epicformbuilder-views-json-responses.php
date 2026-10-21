<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-views-json-response-trait.php';

/**
 * Epicformbuilder_Views_Json_Responses class.
 */
class Epicformbuilder_Views_Json_Responses implements JsonSerializable {

	use Epicformbuilder_Views_Json_Response_Trait;

	/**
	 * Submissions with forms.
	 *
	 * @var Epicformbuilder_Models_Submission[]
	 */
	private array $submissions_with_forms;

	/**
	 * Blurred submission threshold.
	 *
	 * @var int|null
	 */
	private ?int $limit;

	/**
	 * Constructor.
	 *
	 * @param array $submissions_with_forms Submissions with forms.
	 * @param ?int  $limit                  Blurred submission threshold.
	 */
	public function __construct( array $submissions_with_forms, ?int $limit = null ) {
		$this->submissions_with_forms = $submissions_with_forms;
		$this->limit                  = $limit;
	}

	/**
	 * Returns the list of submissions with forms, optionally limited by a threshold.
	 *
	 * @return array
	 * @throws Exception Exception.
	 */
	public function jsonSerialize(): array {
		return $this->dated_list();
	}
}
