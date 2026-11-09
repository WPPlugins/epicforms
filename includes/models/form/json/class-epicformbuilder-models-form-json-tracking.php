<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A form's conversion tracking settings, stored as the top-level `tracking`
 * object of the form JSON and sent to the public form as is (nothing in it
 * is secret).
 *
 * After a successful submission the public form announces it to the
 * tracking scripts the site already runs (see docs/conversion-tracking.md):
 *
 * - `dataLayer`: push to `window.dataLayer` and dispatch the
 *   `epicforms:submitted` DOM event (on by default);
 * - `gtag`: call `gtag( 'event', 'generate_lead' )` when the page has gtag.js;
 * - `metaPixel`: call `fbq( 'track', 'Lead' )` when the page has the Meta Pixel;
 * - `event`: the dataLayer event name, '' for DEFAULT_EVENT.
 *
 * Core never loads a tracking script or contacts a tracking service itself.
 *
 * @since 1.2.0
 */
final class Epicformbuilder_Models_Form_Json_Tracking {

	/** The dataLayer event name when the form doesn't set its own. */
	const DEFAULT_EVENT = 'epicforms_submit';

	/**
	 * A custom event name: letters, digits, underscores and dashes, at most
	 * 40 characters (Google Analytics' limit for event names).
	 * The editor checks the same (src/common/services/ConversionTracking.ts).
	 */
	const EVENT_PATTERN = '/^[A-Za-z0-9_-]{1,40}$/';

	const DEFAULTS = [
		'dataLayer' => true,
		'gtag'      => true,
		'metaPixel' => true,
		'event'     => '',
	];

	/**
	 * The settings with every key present: a switch that isn't a boolean
	 * (or 0/1, "true"/"false") keeps its default, an event name that isn't
	 * valid becomes '' (the default name), unknown keys are dropped.
	 *
	 * @param mixed $data Raw `tracking` value from the form JSON.
	 *
	 * @return array{dataLayer: bool, gtag: bool, metaPixel: bool, event: string}
	 */
	public static function sanitize( $data ): array {
		$data     = is_array( $data ) ? $data : [];
		$tracking = self::DEFAULTS;

		foreach ( [ 'dataLayer', 'gtag', 'metaPixel' ] as $key ) {
			if ( ! array_key_exists( $key, $data ) || ! is_scalar( $data[ $key ] ) ) {
				continue;
			}

			$value = filter_var( $data[ $key ], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
			if ( null !== $value ) {
				$tracking[ $key ] = $value;
			}
		}

		$event             = is_string( $data['event'] ?? null ) ? trim( $data['event'] ) : '';
		$tracking['event'] = 1 === preg_match( self::EVENT_PATTERN, $event ) ? $event : '';

		return $tracking;
	}
}
