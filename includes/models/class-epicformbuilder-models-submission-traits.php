<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Epicformbuilder_Submission_Extractors_Trait {

	/**
	 * Extracts a value from a submission by its ID.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission object.
	 * @param string                            $id The ID of the value to extract.
	 * @return mixed|null
	 */
	public static function extract_by_id( Epicformbuilder_Models_Submission $submission, string $id ) {
		return $submission->json[ $id ] ?? null;
	}
}
