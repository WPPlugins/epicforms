<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-repository.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-uploads.php';

/**
 * Repository for handling export records in Epic Forms Builder.
 *
 * Provides methods to retrieve and manage export data from the database.
 *
 * @package EpicFormBuilder
 */
class Epicformbuilder_Repositories_Exports implements Epicformbuilder_Repository {

	/**
	 *  Default limit for MySQL queries.
	 *
	 * @var int default MySQL query limit
	 */
	public const DEFAULT_LIMIT = 20;

	/**
	 * Table name for exports.
	 *
	 * @var string Name of the database table for exports.
	 */
	public static string $table = 'epicforms_exports';


	/**
	 * Returns export record by UID.
	 *
	 * Retrieves a single export record from the database by its unique identifier (UID).
	 *
	 * @param string $uid Form UID.
	 * @return array
	 */
	public function get( string $uid ): array {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;

		/**
		 * SQL query to get export by UID.
		 *
		 * @lang MySQL SQL
		 */
		$sql = "
			SELECT *
			FROM {$table} AS exp
			WHERE uid = %s
		";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, $uid );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $wpdb->get_row( $query, ARRAY_A );
	}

	/**
	 * Used to insert of update an export record.
	 *
	 * @param Epicformbuilder_Models_Export $export - export model.
	 *
	 * @return bool
	 */
	public function upsert( Epicformbuilder_Models_Export $export ): bool {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = /** @lang MySQL SQL */ "
			INSERT INTO {$table}
			SET
				uid = %s,
				form_uid = %s,
				from_utc = %s,
				to_utc = %s,
				`file` = NULLIF(%s, ''),
				`items` = %d,
				`status` = %s,
				started_utc = %s,
				finished_utc = NULLIF(%s, '')
			ON DUPLICATE KEY
			UPDATE
				`file` = NULLIF(%s, ''),
				`items` = %d,
				`status` = %s,
				finished_utc = NULLIF(%s, '')
		";

		/*
		 * `file` and `finished_utc` are nullable, but $wpdb->prepare() renders a
		 * PHP null as an empty string rather than NULL. Under a strict sql_mode
		 * ('' is not a valid datetime) that fails the whole INSERT with error
		 * 1292, so an export never records that it started; without it the
		 * column silently stores a zero date. NULLIF() turns prepare()'s ''
		 * back into a real NULL.
		 */
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$sql = $wpdb->prepare(
			$sql, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$export->uid,
			$export->form_uid,
			$export->from_utc->format( 'Y-m-d H:i:s' ),
			$export->to_utc->format( 'Y-m-d H:i:s' ),
			$export->file ?: null, // phpcs:ignore Universal.Operators.DisallowShortTernary.Found
			$export->items,
			$export->status,
			$export->started_utc->format( 'Y-m-d H:i:s' ),
			$export->finished_utc ? $export->finished_utc->format( 'Y-m-d H:i:s' ) : null,
			$export->file ?: null, // phpcs:ignore Universal.Operators.DisallowShortTernary.Found
			$export->items,
			$export->status,
			$export->finished_utc ? $export->finished_utc->format( 'Y-m-d H:i:s' ) : null
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (bool) $wpdb->query( $sql );
	}

	/**
	 * Delete export
	 *
	 * @since 1.0.0
	 *
	 * @param string $uid Export UID.
	 * @return bool
	 */
	public function delete( string $uid ): bool {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = $wpdb->prepare( "DELETE FROM {$table} WHERE uid = %s", $uid );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (bool) $wpdb->query( $sql );
	}

	/**
	 * Returns a list of export records for a form.
	 *
	 * Retrieves multiple export records from the database for the given form UID, with optional pagination.
	 *
	 * @param string $form_uid Form UID.
	 * @param int    $start    Start.
	 * @param int    $limit    Limit.
	 *
	 * @return array
	 */
	public function all( string $form_uid, int $start = 0, int $limit = self::DEFAULT_LIMIT ): array {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;

		$sql = /** @lang MySQL SQL */ "
			SELECT *
			FROM {$table} AS rsp
			WHERE form_uid = %s
			ORDER BY started_utc DESC
			LIMIT %d, %d
		";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, $form_uid, $start, $limit );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $wpdb->get_results( $query, ARRAY_A );
	}

	/**
	 * Destroys generated exports that contain a given submission.
	 *
	 * A finished export is a second copy of submission data sitting in the
	 * uploads directory. After an erasure it still holds the pre-erasure
	 * values, so serving it would undo the erasure. The file is deleted and
	 * the job removed rather than regenerated: an export nobody asked for
	 * again is not worth rebuilding, and a stale one is actively harmful.
	 *
	 * @since 1.0.0
	 *
	 * @param string            $form_uid  Form the submission belongs to.
	 * @param DateTimeInterface $submitted When the submission was created.
	 *
	 * @return int Number of export jobs invalidated.
	 */
	public function invalidate_covering( string $form_uid, DateTimeInterface $submitted ): int {
		global $wpdb;

		$table = $wpdb->prefix . static::$table;
		$when  = $submitted->format( 'Y-m-d H:i:s' );

		// Whole days: a file covers every entry of its first and last day,
		// and jobs stored before 1.4.1 carry the clock time the export
		// started at instead of 00:00:00 / 23:59:59.
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = /** @lang MySQL SQL */ "
			SELECT uid, file
			FROM {$table}
			WHERE form_uid = %s
				AND DATE(from_utc) <= DATE(%s)
				AND DATE(to_utc) >= DATE(%s)
		";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $form_uid, $when, $when ), ARRAY_A );

		if ( empty( $rows ) ) {
			return 0;
		}

		$invalidated = 0;

		foreach ( $rows as $row ) {
			if ( ! empty( $row['file'] ) ) {
				// The column stores a bare filename -- see
				// save_export_file() in the realtime export handler, which
				// is also what protected_download() resolves against.
				// basename() is a defensive floor, not the primary
				// contract: it stops a legacy or malformed absolute value
				// from escaping the exports directory.
				$path = Epicformbuilder_Services_Uploads::base_dir() . 'exports/' . basename( $row['file'] );

				if ( file_exists( $path ) ) {
					wp_delete_file( $path );

					if ( file_exists( $path ) ) {
						// The file still holds pre-erasure personal data and
						// could not be removed. An export job nobody can
						// find again is a smaller problem than a CSV full of
						// personal data nobody can find again, so keep the
						// row rather than orphan the file on disk.
						continue;
					}
				}
			}

			$wpdb->delete( $table, [ 'uid' => $row['uid'] ], [ '%s' ] );
			++$invalidated;
		}

		return $invalidated;
	}
}
