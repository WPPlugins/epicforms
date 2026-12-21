<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Epicformbuilder_Views_Json_Forms implements JsonSerializable {

	/** @var Epicformbuilder_Models_Form_Draft[] */
	private array $drafts;

	/**
	 * Form Statistics for the last 30 days
	 *
	 * @var Epicformbuilder_Models_Statistics[]
	 */
	private array $statistics;

	/**
	 * Links of the forms' published standalone pages, by form uid.
	 *
	 * @var array<string,string>
	 */
	private array $page_links;

	/**
	 * Unread count, last entry and unpublished changes, by form uid.
	 *
	 * @var array<string, array{unread:int, last:?int, changes:bool}>
	 */
	private array $summaries;

	/**
	 * The forms list, with each form's counts.
	 *
	 * @since 1.7.0 Takes `$summaries`.
	 *
	 * @param Epicformbuilder_Models_Form_Draft[] $drafts
	 * @param Epicformbuilder_Models_Statistics[] $statistics
	 * @param array<string,string>                $page_links Links of the published standalone pages, by form uid.
	 * @param array<string,array>                 $summaries  `uid => { unread: int, last: ?int, changes: bool }`.
	 */
	public function __construct( array $drafts, array $statistics, array $page_links = [], array $summaries = [] ) {
		$this->drafts     = $drafts;
		$this->statistics = $statistics;
		$this->page_links = $page_links;
		$this->summaries  = $summaries;
	}

	/**
	 * @return mixed[]
	 * @throws Exception
	 */
	public function jsonSerialize(): array {
		// Statistics are kept per UTC day in hourly buckets: each hour is
		// counted by the site's own days, so "Today" starts at the site's
		// midnight and "Last 7 days" is today and the six days before.
		$midnight   = ( new DateTimeImmutable( 'today', wp_timezone() ) )->getTimestamp();
		$from       = [
			'day'   => $midnight,
			'week'  => $midnight - 6 * DAY_IN_SECONDS,
			'month' => $midnight - 29 * DAY_IN_SECONDS,
		];
		$statistics = [];
		foreach ( $this->statistics as $data ) {
			if ( ! isset( $statistics[ $data->form_uid ] ) ) {
				$statistics[ $data->form_uid ] = [
					'month' => 0,
					'week'  => 0,
					'day'   => 0,
				];
			}
			$day = ( new DateTimeImmutable( $data->created_utc->format( 'Y-m-d' ), new DateTimeZone( 'UTC' ) ) )->getTimestamp();
			foreach ( (array) ( $data->json['submissions'] ?? [] ) as $hour => $count ) {
				$at = $day + (int) $hour * HOUR_IN_SECONDS;
				foreach ( $from as $period => $start ) {
					if ( $at >= $start ) {
						$statistics[ $data->form_uid ][ $period ] += (int) $count;
					}
				}
			}
		}

		return array_reduce(
			$this->drafts,
			function ( $acc, $draft ) use ( $statistics ) {
				/** @var array $acc */
				/** @var Epicformbuilder_Models_Form_Draft $draft */
				$data = [
					'uid'         => $draft->uid,
					'title'       => $draft->json->title,
					'description' => $draft->json->description,
					'statistics'  => [
						'month' => $statistics[ $draft->uid ]['month'] ?? 0,
						'week'  => $statistics[ $draft->uid ]['week'] ?? 0,
						'day'   => $statistics[ $draft->uid ]['day'] ?? 0,
					],
				];
				if ( isset( $this->page_links[ $draft->uid ] ) ) {
					$data['pageLink'] = $this->page_links[ $draft->uid ];
				}
				if ( ! is_null( $draft->published ) ) {
					$data['publishedUTC'] = $draft->published->getTimestamp();
				}
				$summary                    = $this->summaries[ $draft->uid ] ?? [];
				$data['unread']             = (int) ( $summary['unread'] ?? 0 );
				$data['lastEntryUTC']       = isset( $summary['last'] ) ? (int) $summary['last'] : null;
				$data['unpublishedChanges'] = ! empty( $summary['changes'] );
				$acc[]                      = $data;
				return $acc;
			},
			[]
		);
	}
}
