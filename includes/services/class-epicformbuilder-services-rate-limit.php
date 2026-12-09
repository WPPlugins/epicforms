<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A coarse cap on how often one caller may hit an endpoint.
 *
 * Stored in transients, so it is per-site (and per owner, since 1.6.0) and
 * disappears on its own. This is
 * not a defence against a determined attacker — a transient counter never is
 * — but the public upload endpoints create real work per request, and an
 * unbounded one is an invitation.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Rate_Limit {

	/**
	 * Records an attempt and reports whether the caller is over the limit.
	 *
	 * Uses a fixed window keyed by the request interval's open time, not a sliding
	 * window that advances with each call. Counts first, then compares, so the limit
	 * is the number of attempts allowed rather than the number after which refusal
	 * begins.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key    Identifies the caller; hashed before storage.
	 * @param int    $limit  Attempts allowed in the window. Zero disables the check.
	 * @param int    $window Window length in seconds.
	 *
	 * @return bool True when this attempt exceeds the limit.
	 */
	public static function exceeded( string $key, int $limit, int $window ): bool {
		if ( 1 > $limit ) {
			return false;
		}

		$transient = Epicformbuilder_Owner::key( 'epicforms_rl_' . md5( $key ) );
		$bucket    = get_transient( $transient );
		$now       = time();

		// A fresh window when there is no bucket, when it is malformed, or when
		// the previous one has elapsed. Storing the start rather than relying on
		// the transient's own expiry is what stops the window sliding forward:
		// set_transient() resets the expiry on every write, so renewing it per
		// request would keep a busy caller blocked far past the window's length.
		if ( ! is_array( $bucket ) || ! isset( $bucket['start'], $bucket['count'] ) || ( (int) $bucket['start'] + $window ) <= $now ) {
			$bucket = [
				'start' => $now,
				'count' => 0,
			];
		}

		if ( (int) $bucket['count'] >= $limit ) {
			return true;
		}

		$bucket['count'] = (int) $bucket['count'] + 1;

		set_transient( $transient, $bucket, max( 1, ( (int) $bucket['start'] + $window ) - $now ) );

		return false;
	}
}
