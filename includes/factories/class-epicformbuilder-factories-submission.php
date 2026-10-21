<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Models. */
require_once __DIR__ . '/../models/class-epicformbuilder-models-form.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-submission.php';


class Epicformbuilder_Factories_Submission {

	/**
	 * @param string        $uid
	 * @param string        $form_uid
	 * @param int           $revision
	 * @param string        $json
	 * @param string        $created_utc
	 * @param ?string       $viewed_utc
	 * @param ?int          $serial_monthly_form_total
	 * @param ?int          $serial_monthly_total
	 *
	 * @return Epicformbuilder_Models_Submission
	 * @throws Exception
	 */
	public function create(
		string $uid,
		string $form_uid,
		int $revision,
		string $json,
		string $created_utc,
		?string $viewed_utc,
		?int $serial_monthly_form_total,
		?int $serial_monthly_total
	) : Epicformbuilder_Models_Submission {
		$submission                            = new Epicformbuilder_Models_Submission();
		$submission->uid                       = $uid;
		$submission->form_uid                  = $form_uid;
		$submission->revision                  = $revision;
		$submission->json                      = json_decode( $json, true );
		$submission->created_utc               = new DateTime( $created_utc, new DateTimeZone( 'UTC' ) );

		/*
		 * Legacy rows only. Before the repository wrapped the placeholder in
		 * NULLIF(), an unviewed submission stored a zero date instead of NULL on
		 * servers with a lenient sql_mode. Passing that to DateTime yields a
		 * year -0001 date, so keep mapping it back to null for rows written by
		 * earlier versions.
		 */
		$viewed_utc = '0000-00-00 00:00:00' === $viewed_utc ? null : $viewed_utc;
		$submission->viewed_utc                = ! is_null( $viewed_utc )
			? new DateTime( $viewed_utc, new DateTimeZone( 'UTC' ) )
			: null;

		$submission->serial_monthly_total      = $serial_monthly_total;
		$submission->serial_monthly_form_total = $serial_monthly_form_total;

		return $submission;
	}
}
