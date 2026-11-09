<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-views-json-response-trait.php';

class Epicformbuilder_Views_Json_Statistics implements JsonSerializable {

	use Epicformbuilder_Views_Json_Response_Trait;

	private DateTimeInterface $start;

	private DateTimeInterface $end;

	private array $statistics;

	/**
	 * @param DateTimeInterface $start
	 * @param DateTimeInterface $end
	 * @param array             $statistics
	 */
	public function __construct( DateTimeInterface $start, DateTimeInterface $end, array $statistics ) {
		$this->start      = $start;
		$this->end        = $end;
		$this->statistics = $statistics;
	}

	/**
	 * @return mixed[]
	 * @throws Exception
	 */
	public function jsonSerialize(): array {
		$step  = new DateInterval( 'P1D' );
		$start = clone $this->start;

		$output = [
			'submissions' => [],
			'donuts'      => [],
		];

		// Answers to choice fields, added up over every day of the period.
		$donuts = [];

		do {
			$date = $start->format( 'Y-m-d' );
			if ( ! isset( $this->statistics[ $date ] ) ) {
				$output['submissions'][ $date ] = 0;
			} else {
				$output['submissions'][ $date ] = array_sum( $this->statistics[ $date ]->json['submissions'] );
				foreach ( $this->statistics[ $date ]->json['fields'] as $key => $value ) {
					if ( ! isset( $donuts[ $key ] ) ) {
						$donuts[ $key ] = $value;
					} else {
						$donuts[ $key ]['label'] = $value['label'];
						foreach ( $value['options'] as $name => $count ) {
							if ( ! isset( $donuts[ $key ]['options'][ $name ] ) ) {
								$donuts[ $key ]['options'][ $name ] = $count;
							} else {
								$donuts[ $key ]['options'][ $name ] += $count;
							}
						}
					}
				}
			}
			$start->add( $step );
		} while ( $start <= $this->end );

		$output['donuts'] = array_values( $donuts );

		return $output;
	}
}
