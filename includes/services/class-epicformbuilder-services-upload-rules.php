<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The limits a form owner set on a File field, as the server enforces them.
 *
 * Uppy enforces these in the browser, which is a convenience for the visitor
 * and no constraint at all on anyone else: the upload route is public. This
 * is the server's own answer, derived from the published form.
 *
 * Pure (no database, filesystem or request): callers pass the items already
 * recorded for the field.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_Upload_Rules {

	/**
	 * Whether a field accepts uploads.
	 *
	 * An upload route must refuse a request naming, say, a text field -
	 * otherwise a caller chooses where in the form their file lands.
	 *
	 * @param mixed $field Field definition from the stored form.
	 *
	 * @return bool
	 */
	public static function is_upload_field( $field ): bool {
		return is_object( $field ) && isset( $field->component ) && Epicformbuilder_Models_Form_Json_Field::TYPE_FILE === (string) $field->component;
	}

	/**
	 * Checks the file's type (against the field's own list) and the count.
	 *
	 * @param object $field     Field definition from the stored form.
	 * @param array  $recorded  Items already recorded for this field, keyed by item key.
	 * @param string $extension Lowercase extension without a leading dot.
	 * @param string $mime      Content type, or an empty string when unknown.
	 *
	 * @return WP_Error|null Null when the file is acceptable.
	 */
	public static function check_candidate( $field, array $recorded, string $extension, string $mime ): ?WP_Error {
		if ( ! self::type_allowed( $field, $extension, $mime ) ) {
			return self::type_refused();
		}

		if ( count( $recorded ) >= self::max_files( $field ) ) {
			return new WP_Error(
				'epicforms_too_many_files',
				__( 'No more files can be added to this field.', 'epicforms' ),
				[ 'status' => 400 ]
			);
		}

		return null;
	}

	/**
	 * How many files the field accepts in total: one for a single-file field,
	 * otherwise its count, a non-positive count reading as 1 (a cleared count
	 * input must not turn into "unlimited").
	 *
	 * @param object $field Field definition from the stored form.
	 *
	 * @return int At least 1.
	 */
	public static function max_files( $field ): int {
		if ( isset( $field->multiple ) && false === $field->multiple ) {
			return 1;
		}

		$max = isset( $field->max_number_of_files ) ? (int) $field->max_number_of_files : 0;

		return max( 1, $max );
	}

	/**
	 * Checks a file's size against the per-file and combined limits (0 = no
	 * limit of the field's own).
	 *
	 * @param object $field    Field definition from the stored form.
	 * @param array  $recorded Items already recorded for this field, keyed by item key.
	 * @param int    $size     Size of the candidate file in bytes.
	 *
	 * @return WP_Error|null Null when the file is acceptable.
	 */
	public static function check_size( $field, array $recorded, int $size ): ?WP_Error {
		$max_file = isset( $field->max_file_size ) ? (int) $field->max_file_size : 0;

		if ( 0 < $max_file && $size > $max_file ) {
			return self::too_large();
		}

		$max_total = isset( $field->max_total_file_size ) ? (int) $field->max_total_file_size : 0;

		if ( 0 < $max_total && ( self::recorded_bytes( $recorded ) + $size ) > $max_total ) {
			return new WP_Error(
				'epicforms_total_too_large',
				__( 'Those files together are larger than this field allows.', 'epicforms' ),
				[ 'status' => 400 ]
			);
		}

		return null;
	}

	/**
	 * The fixed refusal for a file over a size limit.
	 *
	 * @return WP_Error
	 */
	public static function too_large(): WP_Error {
		return new WP_Error(
			'epicforms_file_too_large',
			__( 'That file is larger than this field allows.', 'epicforms' ),
			[ 'status' => 400 ]
		);
	}

	/**
	 * The fixed refusal for a file type that isn't accepted.
	 *
	 * @return WP_Error
	 */
	public static function type_refused(): WP_Error {
		return new WP_Error(
			'epicforms_file_type_not_allowed',
			__( 'That file type cannot be uploaded to this field.', 'epicforms' ),
			[ 'status' => 400 ]
		);
	}

	/**
	 * Whether the field's own type list permits this file. Entries come from
	 * the editor in Uppy's format: a wildcard (`image/*`), an exact type
	 * (`image/jpeg`) or an extension (`.jpg`). An empty list adds no
	 * restriction of its own (the site-wide list still applies).
	 *
	 * @param object $field     Field definition from the stored form.
	 * @param string $extension Lowercase extension without a leading dot.
	 * @param string $mime      Content type, or an empty string when unknown.
	 *
	 * @return bool
	 */
	public static function type_allowed( $field, string $extension, string $mime ): bool {
		$allowed = isset( $field->allowed_file_types ) ? (array) $field->allowed_file_types : [];
		$allowed = array_filter( array_map( static fn( $e ) => strtolower( trim( (string) $e ) ), $allowed ) );

		if ( [] === $allowed ) {
			return true;
		}

		$extension = strtolower( $extension );
		$mime      = strtolower( $mime );

		foreach ( $allowed as $entry ) {
			if ( 0 === strpos( $entry, '.' ) ) {
				if ( ltrim( $entry, '.' ) === $extension ) {
					return true;
				}

				continue;
			}

			if ( '/*' === substr( $entry, -2 ) ) {
				if ( '' !== $mime && 0 === strpos( $mime, substr( $entry, 0, -1 ) ) ) {
					return true;
				}

				continue;
			}

			if ( '' !== $mime && $entry === $mime ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Sums the sizes of the items already recorded for a field.
	 *
	 * @param array $recorded Items keyed by item key.
	 *
	 * @return int
	 */
	private static function recorded_bytes( array $recorded ): int {
		$total = 0;

		foreach ( $recorded as $row ) {
			$total += isset( $row['value']['size'] ) ? (int) $row['value']['size'] : 0;
		}

		return $total;
	}
}
