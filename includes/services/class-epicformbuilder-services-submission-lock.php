<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entries an add-on keeps locked (a plan's monthly cap, say): they are
 * stored and listed, but their answers stay on the server until the add-on
 * unlocks them. Core never locks one itself.
 *
 * @since 1.5.0
 */
class Epicformbuilder_Services_Submission_Lock {

	public const CODE = 'epicforms_entry_locked';

	/**
	 * Whether an entry's answers are kept back.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The entry.
	 *
	 * @return bool
	 */
	public static function is_locked( Epicformbuilder_Models_Submission $submission ): bool {
		/**
		 * Filters whether an entry is locked: listed (date, read state, spam
		 * folder) but with no answers, files or sender in the dashboard,
		 * exports, AI agent replies or downloads.
		 *
		 * @since 1.5.0
		 *
		 * @param bool                              $locked     False by default.
		 * @param Epicformbuilder_Models_Submission $submission The entry (`over_limit_utc` says whether it was marked over a limit).
		 */
		return true === (bool) apply_filters( 'epicforms_submission_locked', false, $submission );
	}

	/**
	 * The entry as it may be shown: itself, or a copy with no answers when
	 * it is locked.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The entry.
	 *
	 * @return Epicformbuilder_Models_Submission
	 */
	public static function guard( Epicformbuilder_Models_Submission $submission ): Epicformbuilder_Models_Submission {
		if ( ! self::is_locked( $submission ) ) {
			return $submission;
		}

		$copy          = clone $submission;
		$copy->json    = [];
		$copy->user_id = null;

		return $copy;
	}

	/**
	 * Whether a guarded copy came back without its answers.
	 *
	 * @param Epicformbuilder_Models_Submission $original The entry.
	 * @param Epicformbuilder_Models_Submission $shown    What guard() returned.
	 *
	 * @return bool
	 */
	public static function was_locked( Epicformbuilder_Models_Submission $original, Epicformbuilder_Models_Submission $shown ): bool {
		return $original !== $shown;
	}

	/**
	 * The error a request for a locked entry's content answers with.
	 *
	 * @return WP_Error
	 */
	public static function refusal(): WP_Error {
		return new WP_Error(
			self::CODE,
			__( 'This entry is locked.', 'epicforms' ),
			[ 'status' => 403 ]
		);
	}
}
