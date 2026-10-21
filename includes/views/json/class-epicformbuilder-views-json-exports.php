<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-views-json-response-trait.php';

class Epicformbuilder_Views_Json_Exports implements JsonSerializable {

	use Epicformbuilder_Views_Json_Response_Trait;

	/**
	 * Export
	 *
	 * @var array
	 */
	private array $exports;

	/**
	 * Constructor for the Exports JSON view.
	 *
	 * @param array $exports Array of export records.
	 */
	public function __construct( array $exports ) {
		$this->exports = $exports;
	}

	/**
	 * Serialize data
	 *
	 * @return array
	 * @throws Exception Exception.
	 */
	public function jsonSerialize(): array {
		return array_map(
			function ( $export ) {
				return [
					'uid'      => $export['uid'],
					'to'       => $export['to_utc'],
					'from'     => $export['from_utc'],
					'filename' => basename( $export['file'] ?? '' ),
					'download' => Epicformbuilder_Services_Uploads::download_url( 'exports', basename( $export['file'] ?? '' ) ),
					'items'    => $export['items'],
					'status'   => $export['status'],
					'started'  => $export['started_utc'],
					'finished' => $export['finished_utc'] ?? null,
				];
			},
			$this->exports
		);
	}
}
