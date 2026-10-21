<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-exports.php';
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-exports.php';

class Epicformbuilder_Handlers_REST_API_Form_Exports_Get implements Epicformbuilder_REST_API_Handler {

	/**
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$form_uid = $request->get_param( 'form' ) ?? '';

			$start = intval( $request->get_param( 'start' ) ?? 0 );
			$limit = intval( $request->get_param( 'limit' ) ?? Epicformbuilder_Repositories_Exports::DEFAULT_LIMIT );

			$exports_repository = new Epicformbuilder_Repositories_Exports();
			$exports = $exports_repository->all( $form_uid, $start, $limit );

			$output = new Epicformbuilder_Views_Json_Exports( $exports );

			return new WP_REST_Response( $output );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * Returns /epicformbuilder/v1/config endpoint JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}
}
