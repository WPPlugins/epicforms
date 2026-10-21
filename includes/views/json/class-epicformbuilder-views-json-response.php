<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../trait/class-epicformbuilder-views-trait-responses.php';

class Epicformbuilder_Views_Json_Response implements JsonSerializable {

	use Epicformbuilder_Response_Trait;

	private array $response;

	private ?int $limit;

	/**
	 * @param array $response
	 */
	public function __construct( array $response, ?int $limit = null ) {
		$this->response = $response;
		$this->limit    = $limit;
	}

	/**
	 * Serialize only the response data
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return $this->response();
	}
}
