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
	 * Spam entries that arrived in the period, not counted in `submissions`.
	 *
	 * @var int
	 */
	private int $spam;

	/**
	 * The clock whose days the period is made of.
	 *
	 * @var DateTimeZone
	 */
	private DateTimeZone $zone;

	/**
	 * A form's statistics over a period.
	 *
	 * Statistics are stored per UTC day, in UTC-hour buckets. Each bucket
	 * counts on the day of $zone its hour starts on, so a period means
	 * the same days as the site's clock (an offset that isn't whole hours
	 * puts each bucket on the day its start falls on). A stored day's
	 * choice answers aren't kept per hour: they count on the day of $zone
	 * that the stored day's noon falls on.
	 *
	 * @since 1.7.0 Takes `$spam` and `$zone`.
	 *
	 * @param DateTimeInterface $start      First day (its `Y-m-d`).
	 * @param DateTimeInterface $end        Last day (its `Y-m-d`).
	 * @param array             $statistics Stored statistics by UTC `Y-m-d`.
	 * @param int               $spam       Spam entries that arrived in the period.
	 * @param DateTimeZone|null $zone       The days' clock; null for UTC.
	 */
	public function __construct( DateTimeInterface $start, DateTimeInterface $end, array $statistics, int $spam = 0, ?DateTimeZone $zone = null ) {
		$this->start      = $start;
		$this->end        = $end;
		$this->statistics = $statistics;
		$this->spam       = $spam;
		$this->zone       = $zone ?? new DateTimeZone( 'UTC' );
	}

	/**
	 * @return mixed[]
	 * @throws Exception
	 */
	public function jsonSerialize(): array {
		$utc  = new DateTimeZone( 'UTC' );
		$days = [];

		// Calendar days, counted on dates alone so a clock change can't skip or repeat one.
		$day  = DateTime::createFromFormat( '!Y-m-d', $this->start->format( 'Y-m-d' ), $utc );
		$last = $this->end->format( 'Y-m-d' );
		while ( false !== $day && $day->format( 'Y-m-d' ) <= $last ) {
			$days[ $day->format( 'Y-m-d' ) ] = 0;
			$day->modify( '+1 day' );
		}

		$from  = DateTime::createFromFormat( '!Y-m-d', $this->start->format( 'Y-m-d' ), $this->zone );
		$until = DateTime::createFromFormat( '!Y-m-d', $last, $this->zone );
		$from  = false === $from ? 0 : $from->getTimestamp();
		// The first moment after the last day (back to midnight: see Export::site_days()).
		$until = false === $until ? 0 : $until->modify( '+1 day' )->setTime( 0, 0 )->getTimestamp();

		$in_range = static function ( int $moment ) use ( $from, $until ): bool {
			return $moment >= $from && $moment < $until;
		};

		// Answers to choice fields, added up over every day of the period.
		$donuts = [];

		foreach ( $this->statistics as $date => $row ) {
			$midnight = DateTime::createFromFormat( '!Y-m-d', (string) $date, $utc );
			if ( false === $midnight ) {
				continue;
			}
			$midnight = $midnight->getTimestamp();

			foreach ( (array) ( $row->json['submissions'] ?? [] ) as $hour => $count ) {
				$moment = $midnight + (int) $hour * HOUR_IN_SECONDS;
				if ( ! $in_range( $moment ) ) {
					continue;
				}

				$on = ( new DateTimeImmutable( '@' . $moment ) )->setTimezone( $this->zone )->format( 'Y-m-d' );
				if ( isset( $days[ $on ] ) ) {
					$days[ $on ] += (int) $count;
				}
			}

			if ( ! $in_range( $midnight + 12 * HOUR_IN_SECONDS ) ) {
				continue;
			}

			foreach ( (array) ( $row->json['fields'] ?? [] ) as $key => $value ) {
				if ( ! isset( $donuts[ $key ] ) ) {
					$donuts[ $key ] = $value;
					continue;
				}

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

		return [
			'submissions' => $days,
			'donuts'      => array_values( $donuts ),
			'spam'        => $this->spam,
		];
	}
}
