<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Epicformbuilder_Views_Json_Forms implements JsonSerializable {

	/** @var Epicformbuilder_Models_Form_Draft[] */
	private array $drafts;

	/**
	 * Form Statistics for the last 30 days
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
	 * @param Epicformbuilder_Models_Form_Draft[] $drafts
	 * @param Epicformbuilder_Models_Statistics[] $statistics
	 * @param array<string,string>                $page_links Links of the published standalone pages, by form uid.
	 */
	public function __construct( array $drafts, array $statistics, array $page_links = [] ) {
		$this->drafts     = $drafts;
		$this->statistics = $statistics;
		$this->page_links = $page_links;
	}

	/**
	 * @return mixed[]
	 * @throws Exception
	 */
	public function jsonSerialize(): array {
		$date       = new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
		$statistics = [];
		foreach ( $this->statistics as $data ) {
			$days        = intval( $date->diff( $data->created_utc )->days );
			$submissions = array_sum( $data->json['submissions'] );
			if ( ! isset( $statistics[ $data->form_uid ] ) ) {
				$statistics[ $data->form_uid ] = [
					'month' => 0,
					'week'  => 0,
					'day'   => 0,
				];
			}
			$statistics[ $data->form_uid ]['month'] += $submissions;
			if ( 7 >= $days ) {
				$statistics[ $data->form_uid ]['week'] += $submissions;
			}
			if ( 0 === $days ) {
				$statistics[ $data->form_uid ]['day'] += $submissions;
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
				$acc[] = $data;
				return $acc;
			},
			[]
		);
	}
}
