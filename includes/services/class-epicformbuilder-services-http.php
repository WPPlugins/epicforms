<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tags Epic Forms' outgoing requests so the logger can pick them out (since 1.7.0).
 */
class Epicformbuilder_Services_Http {

	/**
	 * Header set on every tagged request.
	 *
	 * @since 1.7.0
	 */
	public const HEADER = 'X-Epic-Forms-Request';

	/**
	 * Tags request arguments for logging.
	 *
	 * @since 1.7.0
	 *
	 * @param array    $args    Arguments for wp_remote_request() and friends.
	 * @param string[] $secrets Values to hide in this request's log lines, such as a webhook URL.
	 *
	 * @return array The arguments with the header and the secrets added.
	 */
	public static function args( array $args, array $secrets = [] ): array {
		$headers = $args['headers'] ?? [];

		// WordPress also takes headers as "Name: value" lines; keep them.
		if ( is_string( $headers ) ) {
			$lines   = preg_split( '/\r\n|\r|\n/', $headers );
			$headers = [];

			foreach ( is_array( $lines ) ? $lines : [] as $line ) {
				$colon = strpos( $line, ':' );
				if ( false === $colon || 0 === $colon ) {
					continue;
				}

				$headers[ trim( substr( $line, 0, $colon ) ) ] = trim( substr( $line, $colon + 1 ) );
			}
		}

		// A Requests headers dictionary (as wp_remote_retrieve_headers() returns), or any other list of them.
		if ( is_object( $headers ) && method_exists( $headers, 'getAll' ) ) {
			$headers = $headers->getAll();
		} elseif ( $headers instanceof Traversable ) {
			$headers = iterator_to_array( $headers );
		}

		$headers = is_array( $headers ) ? $headers : [];

		$headers[ self::HEADER ] = '1';
		$args['headers']         = $headers;

		// WordPress hands custom arguments on to the http_api_debug action.
		$args['epicforms_log_request_secrets'] = array_values( array_filter( array_map( 'strval', $secrets ) ) );

		return $args;
	}
}
