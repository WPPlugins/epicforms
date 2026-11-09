<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitizes data core keeps for add-ons without interpreting it: a form's
 * `logic` entries and an action's `addons` settings.
 *
 * @since 1.2.0
 */
final class Epicformbuilder_Builders_Opaque {

	/**
	 * Cleans an add-on's opaque array: safe keys, valid single-line strings
	 * of at most 1000 characters, scalars, bounded depth.
	 *
	 * @param array $data  Array to clean.
	 * @param int   $depth Levels of nested arrays still allowed below this one.
	 *
	 * @return array
	 */
	public static function clean( array $data, int $depth ): array {
		$out = [];

		foreach ( $data as $key => $value ) {
			if ( ! preg_match( '/^[A-Za-z0-9_]+$/', (string) $key ) ) {
				continue;
			}

			if ( is_array( $value ) ) {
				$value = $depth > 0 ? self::clean( $value, $depth - 1 ) : [];
			} elseif ( is_string( $value ) ) {
				$value = mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/u', '', wp_check_invalid_utf8( $value, true ) ), 0, 1000 );
			} elseif ( ! is_int( $value ) && ! is_float( $value ) && ! is_bool( $value ) && null !== $value ) {
				continue;
			}

			$out[ $key ] = $value;
		}

		// A list stays a list (core supports PHP 7.4, so no array_is_list()).
		$is_list = [] === $data || array_keys( $data ) === range( 0, count( $data ) - 1 );

		return $is_list ? array_values( $out ) : $out;
	}

	/**
	 * An action's `addons` map: one settings object per add-on, keyed by the
	 * add-on's name. Anything else (a list, a scalar under a name) is dropped.
	 *
	 * @param mixed $data Raw `addons` value.
	 *
	 * @return array<string, array>
	 */
	public static function addons( $data ): array {
		if ( ! is_array( $data ) ) {
			return [];
		}

		$out = [];

		// An add-on's settings and three levels below them.
		foreach ( self::clean( $data, 4 ) as $name => $settings ) {
			if ( is_string( $name ) && is_array( $settings ) ) {
				$out[ $name ] = $settings;
			}
		}

		return $out;
	}
}
