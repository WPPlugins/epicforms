<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Epicformbuilder_Views_Json_Form_For_Public implements JsonSerializable {

	/** Keys that look like credentials are never sent to visitors, whatever the component. */
	const SECRET_KEY_PATTERN = '/(secret|token|password|apikey|api_key|accesskeyid|bucketname|privatekey|clientsecret|transactionkey|webhook)/i';

	private Epicformbuilder_Models_Form_Json $json;

	/**
	 * Json View
	 *
	 * @param Epicformbuilder_Models_Form_Json $json
	 */
	public function __construct( Epicformbuilder_Models_Form_Json $json ) {
		$this->json = $json;
	}

	/**
	 * Removes any key that looks like a credential, whatever the component.
	 * This runs for every field and action instead of a per-component
	 * allow-list, so an add-on's new credential field is stripped by default.
	 *
	 * @param array $part A field or action, already cast to an array.
	 *
	 * @return array
	 */
	private static function strip_secrets( array $part ): array {
		return array_filter(
			$part,
			fn( $k ) => 1 !== preg_match( self::SECRET_KEY_PATTERN, (string) $k ),
			ARRAY_FILTER_USE_KEY
		);
	}

	/**
	 * Serialize data
	 *
	 * @return array
	 * @throws Exception
	 */
	public function jsonSerialize(): array {

		// it's a trick to cast to array.
		$data = json_decode( wp_json_encode( $this->json ), true );

		foreach ( $data['steps'] as $s => $step ) {
			$data['steps'][ $s ]['fields'] = array_map(
				/**
				 * Filters one field as sent to the public form renderer.
				 *
				 * @since 1.0.0
				 *
				 * @param array $field Field data with credential-like keys removed.
				 */
				fn( $field ) => (array) apply_filters( 'epicforms_public_field', self::strip_secrets( $field ) ),
				$step['fields'] ?? []
			);
		}

		$data['actions'] = array_map(
			/**
			 * Filters one action as sent to the public form renderer.
			 *
			 * @since 1.0.0
			 *
			 * @param array $action Action data with credential-like keys removed.
			 */
			fn( $action ) => (array) apply_filters( 'epicforms_public_action', self::strip_secrets( $action ) ),
			$data['actions'] ?? []
		);

		$data['pinned'] = array_map(
			/**
			 * Filters one pinned component as sent to the public form renderer.
			 *
			 * @since 1.1.0
			 *
			 * @param array $item Pinned component data with credential-like keys removed.
			 */
			fn( $item ) => (array) apply_filters( 'epicforms_public_pinned', self::strip_secrets( (array) $item ) ),
			$data['pinned'] ?? []
		);

		return $data;
	}
}
