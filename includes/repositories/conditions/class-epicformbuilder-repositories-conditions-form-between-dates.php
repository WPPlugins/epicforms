<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-repositories-condition.php';

class Epicformbuilder_Repositories_Conditions_Form_Between_Dates implements Epicformbuilder_Repositories_Condition {

	/** @var string[] */
	private array $forms;

	private DateTimeInterface $from_utc;

	private DateTimeInterface $to_utc;

	public function __construct( array $forms, DateTimeInterface $from_utc, DateTimeInterface $to_utc ) {
		$this->forms    = $forms;
		$this->from_utc = $from_utc;
		$this->to_utc   = $to_utc;
	}

	/**
	 * @return mixed[]
	 */
	public function get(): array {
		return [
			$this->forms,
			$this->from_utc->format( 'Y-m-d' ),
			$this->to_utc->format( 'Y-m-d' ),
		];
	}
}
