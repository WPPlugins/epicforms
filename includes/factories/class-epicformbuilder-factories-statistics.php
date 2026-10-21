<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Epicformbuilder_Factories_Statistics {

	/**
	 * @param string $form_uid
	 * @param string $json
	 * @param string $created_utc
	 * @return Epicformbuilder_Models_Statistics
	 * @throws Exception
	 */
	public function create( string $form_uid, string $json, string $created_utc ): Epicformbuilder_Models_Statistics {

		$statistics = new Epicformbuilder_Models_Statistics();

		$statistics->form_uid    = $form_uid;
		$statistics->json        = json_decode( $json, true );
		$statistics->created_utc = new DateTime( $created_utc, new DateTimeZone( 'UTC' ) );

		return $statistics;
	}
}
