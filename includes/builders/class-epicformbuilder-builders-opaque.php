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
	 * Cleans an add-on's opaque array: safe keys, valid strings of at most
	 * 1000 characters without control characters, scalars, bounded depth.
	 *
	 * @since 1.3.0 `$multiline` keeps tabs and line breaks.
	 *
	 * @param array $data      Array to clean.
	 * @param int   $depth     Levels of nested arrays still allowed below this one.
	 * @param bool  $multiline Keep tabs and line breaks in strings (text an owner types over several lines).
	 *
	 * @return array
	 */
	public static function clean( array $data, int $depth, bool $multiline = false ): array {
		$out = [];

		$control = $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u';

		foreach ( $data as $key => $value ) {
			if ( ! preg_match( '/^[A-Za-z0-9_]+$/', (string) $key ) ) {
				continue;
			}

			if ( is_array( $value ) ) {
				$value = $depth > 0 ? self::clean( $value, $depth - 1, $multiline ) : [];
			} elseif ( is_string( $value ) ) {
				$value = mb_substr( (string) preg_replace( $control, '', wp_check_invalid_utf8( $value, true ) ), 0, 1000 );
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
	 * An action's or a form's `addons` map: one settings object per add-on,
	 * keyed by the add-on's name. Anything else (a list, a scalar under a
	 * name) is dropped. Strings keep their tabs and line breaks (since 1.3.0).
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
		foreach ( self::clean( $data, 4, true ) as $name => $settings ) {
			if ( is_string( $name ) && is_array( $settings ) ) {
				$out[ $name ] = $settings;
			}
		}

		return $out;
	}
}
