<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A form's schedule and entry limit settings, stored as the top-level
 * `availability` object of the form JSON. They never reach the public form:
 * the server decides (see Epicformbuilder_Services_Availability).
 *
 * - `opensAt` / `closesAt`: the site's wall-clock time, `Y-m-d H:i`, read in
 *   the site time zone when checked; '' for none.
 * - `total`: a cap on the form's entries, over `lifetime` or one calendar
 *   `day`, `week`, `month` or `year`.
 * - `person`: a cap on one person's entries (a signed-in user, or the guest's
 *   email from `emailField`), `ever` or over one calendar period.
 * - `messages`: what a visitor reads when the form can't take an entry;
 *   '' for the built-in text.
 *
 * @since 1.3.0
 */
final class Epicformbuilder_Models_Form_Json_Availability {

	const DATE_FORMAT = 'Y-m-d H:i';

	/** Calendar periods a limit can be counted over, besides its "no period" value. */
	const PERIODS = [ 'day', 'week', 'month', 'year' ];

	const DEFAULTS = [
		'opensAt'  => '',
		'closesAt' => '',
		'total'    => [
			'enabled' => false,
			'count'   => 100,
			'period'  => 'lifetime',
		],
		'person'   => [
			'enabled'    => false,
			'count'      => 1,
			'period'     => 'ever',
			'emailField' => '',
		],
		'messages' => [
			'notOpen'     => '',
			'closed'      => '',
			'periodLimit' => '',
			'personLimit' => '',
		],
	];

	/**
	 * The settings with every key present: a date that isn't a real
	 * `Y-m-d H:i` becomes '', a count is a whole number of at least 1, a
	 * period that isn't allowed and a switch that isn't a boolean keep their
	 * default, messages are plain text, unknown keys are dropped.
	 *
	 * @param mixed $data Raw `availability` value from the form JSON.
	 *
	 * @return array{opensAt: string, closesAt: string, total: array{enabled: bool, count: int, period: string}, person: array{enabled: bool, count: int, period: string, emailField: string}, messages: array{notOpen: string, closed: string, periodLimit: string, personLimit: string}}
	 */
	public static function sanitize( $data ): array {
		$data     = is_array( $data ) ? $data : [];
		$defaults = self::DEFAULTS;

		return [
			'opensAt'  => self::date( $data['opensAt'] ?? null ),
			'closesAt' => self::date( $data['closesAt'] ?? null ),
			'total'    => self::limit( $data['total'] ?? null, $defaults['total'], 'lifetime' ),
			'person'   => self::limit( $data['person'] ?? null, $defaults['person'], 'ever' )
				+ [ 'emailField' => self::text( is_array( $data['person'] ?? null ) ? ( $data['person']['emailField'] ?? null ) : null, false ) ],
			'messages' => self::messages( $data['messages'] ?? null ),
		];
	}

	/**
	 * A date setting that is a real `Y-m-d H:i`.
	 *
	 * @param mixed $value Raw date.
	 *
	 * @return string The date when it is a real `Y-m-d H:i`, else ''.
	 */
	private static function date( $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$value = trim( $value );
		$date  = DateTimeImmutable::createFromFormat( '!' . self::DATE_FORMAT, $value, new DateTimeZone( 'UTC' ) );

		return false !== $date && $date->format( self::DATE_FORMAT ) === $value ? $value : '';
	}

	/**
	 * A `total` or `person` limit, checked.
	 *
	 * @param mixed                                            $raw      Raw `total` or `person`.
	 * @param array{enabled: bool, count: int, period: string} $defaults The defaults (it may carry more keys).
	 * @param string                                           $none     The period value that means "no calendar period".
	 *
	 * @return array{enabled: bool, count: int, period: string}
	 */
	private static function limit( $raw, array $defaults, string $none ): array {
		$raw   = is_array( $raw ) ? $raw : [];
		$limit = [
			'enabled' => $defaults['enabled'],
			'count'   => $defaults['count'],
			'period'  => $defaults['period'],
		];

		if ( isset( $raw['enabled'] ) && is_scalar( $raw['enabled'] ) ) {
			$enabled = filter_var( $raw['enabled'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
			if ( null !== $enabled ) {
				$limit['enabled'] = $enabled;
			}
		}

		if ( isset( $raw['count'] ) && is_numeric( $raw['count'] ) ) {
			$limit['count'] = max( 1, (int) $raw['count'] );
		}

		if ( isset( $raw['period'] ) && is_string( $raw['period'] ) && ( $none === $raw['period'] || in_array( $raw['period'], self::PERIODS, true ) ) ) {
			$limit['period'] = $raw['period'];
		}

		return $limit;
	}

	/**
	 * The visitor messages, plain text.
	 *
	 * @param mixed $raw Raw `messages`.
	 *
	 * @return array{notOpen: string, closed: string, periodLimit: string, personLimit: string}
	 */
	private static function messages( $raw ): array {
		$raw      = is_array( $raw ) ? $raw : [];
		$messages = [];

		foreach ( array_keys( self::DEFAULTS['messages'] ) as $key ) {
			$messages[ $key ] = self::text( $raw[ $key ] ?? null, true );
		}

		return $messages;
	}

	/**
	 * A text setting as plain text.
	 *
	 * @param mixed $value     Raw text.
	 * @param bool  $multiline Keep line breaks.
	 *
	 * @return string Plain text, '' when it isn't a string.
	 */
	private static function text( $value, bool $multiline ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		return trim( $multiline ? sanitize_textarea_field( $value ) : sanitize_text_field( $value ) );
	}
}
