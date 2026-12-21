<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deletes log files that are older than the retention period.
 *
 * Works on file paths only, so the hourly cron can run it without an owner.
 *
 * @since 1.7.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Log_Retention {

	/**
	 * Days a log file is kept.
	 *
	 * @since 1.7.0
	 *
	 * @var int
	 */
	public const KEEP_DAYS = 30;

	/**
	 * Deletes every log file dated before the cutoff, in the install folder and in every owner folder.
	 *
	 * @since 1.7.0
	 *
	 * @param int $now Unix time to count back from. 0 means now.
	 * @return int Number of files deleted.
	 */
	public static function purge( int $now = 0 ): int {
		if ( $now <= 0 ) {
			$now = time();
		}

		$cutoff  = gmdate( 'Y-m-d', $now - self::KEEP_DAYS * DAY_IN_SECONDS );
		$base    = Epicformbuilder_Services_Uploads::install_dir();
		$files   = array_merge(
			(array) glob( $base . 'logs/*.log' ),
			(array) glob( $base . 'o-*/logs/*.log' )
		);
		$deleted = 0;

		foreach ( $files as $file ) {
			if ( ! preg_match( '/^(\d{4}-\d{2}-\d{2})(?:-[0-9a-f]{12})?\.log$/', basename( $file ), $m ) ) {
				continue;
			}

			// Reject impossible dates such as 2026-13-45.
			if ( gmdate( 'Y-m-d', (int) strtotime( $m[1] . ' 00:00:00 UTC' ) ) !== $m[1] ) {
				continue;
			}

			if ( $m[1] >= $cutoff ) {
				continue;
			}

			if ( @unlink( $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.unlink_unlink -- a file another process already removed is not an error.
				++$deleted;
			}
		}

		return $deleted;
	}
}
