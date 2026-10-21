<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-repository.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-statistics.php';

class Epicformbuilder_Repositories_Statistics implements Epicformbuilder_Repository {

	/**
	 * Database table name.
	 *
	 * @var string
	 */
	public static string $table = 'epicforms_statistics';

	/**
	 * Returns a list of statistics for the given form ids. If $key is not null, the resulting array will be indexed
	 * according to the value returned by $key callable.
	 *
	 * @param Epicformbuilder_Repositories_Condition|Epicformbuilder_Repositories_Conditions_Form_Between_Dates $condition
	 * @param callable|null $key -  callable, receives Statistics object as a parameter,
	 *                              must return a value used as a key in resulting array
	 *
	 * @return Epicformbuilder_Models_Statistics[]
	 * @throws Exception
	 */
	public function all( Epicformbuilder_Repositories_Conditions_Form_Between_Dates $condition, ?callable $key = null ): array {
		global $wpdb;

		$form_ids = $condition->get()[0] ?? [];
		if ( empty( $form_ids ) ) {
			return [];
		}

		$placeholders = implode( ', ', array_fill( 0, count( $form_ids ), '%s' ) );
		$table        = $wpdb->prefix . self::$table;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = /** @lang MySQL SQL */ "
			SELECT
			form_uid,
			json,
			created_utc
			FROM {$table}
			WHERE
				form_uid IN ({$placeholders}) AND
				created_utc BETWEEN %s AND %s
			ORDER BY created_utc DESC
		";

		$values = array_merge( array_values( $form_ids ), [ $condition->get()[1], $condition->get()[2] ] );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, $values );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $query, ARRAY_A );

		$statistics_factory = new Epicformbuilder_Factories_Statistics();
		$output             = [];
		foreach ( $rows as $data ) {
			$model = $statistics_factory->create( $data['form_uid'], $data['json'], $data['created_utc'] );
			if ( ! is_null( $key ) ) {
				$output[ $key( $model ) ] = $model;
			} else {
				$output[] = $model;
			}
		}
		return $output;
	}

	/**
	 * Returns a list of recent statistics records.
	 *
	 * @param DateTimeInterface $start Start date.
	 * @param DateTimeInterface $end   End date.
	 *
	 * @return array Array of statistics records, indexed by date in 'Y-m-d' format.
	 * @throws Exception
	 */
	public function get_recent( DateTimeInterface $start, DateTimeInterface $end ) {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;
		$sql   = /** @lang MySQL SQL */ "
			SELECT
			JSON_EXTRACT(json, '$.submissions') AS 24h, created_utc
			FROM {$table}
			WHERE created_utc BETWEEN %s AND %s
		";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, $start->format( 'Y-m-d' ), $end->format( 'Y-m-d' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $query, ARRAY_A );

		$days       = new DatePeriod( $start, new DateInterval( 'P1D' ), $end );
		$statistics = array_reduce(
			array_merge( iterator_to_array( $days ), [ $end ] ),
			function ( $acc, $date ) {
				$acc[ $date->format( 'Y-m-d' ) ] = array_fill( 0, 24, 0 );
				return $acc;
			},
			[]
		);
		foreach ( $rows as $data ) {
			$date                = ( new DateTime( $data['created_utc'], new DateTimeZone( 'UTC' ) ) )->format( 'Y-m-d' );
			$statistics[ $date ] = array_map(
				function ( ...$arrays ) {
					return array_sum( $arrays );
				},
				$statistics[ $date ] ?? array_fill( 0, 24, 0 ),
				json_decode( $data['24h'] )
			);
		}
		return $statistics;
	}


	/**
	 * Used to insert of update a statistics record.
	 *
	 * @param Epicformbuilder_Models_Statistics $statistics - statistics model.
	 *
	 * @return bool true on success, false on failure.
	 */
	public function upsert( Epicformbuilder_Models_Statistics $statistics ): bool {
		global $wpdb;

		$table = $wpdb->prefix . self::$table;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = /** @lang MySQL SQL */ "INSERT INTO {$table} SET form_uid = %s, `json` = %s, created_utc = %s ON DUPLICATE KEY UPDATE `json` = %s";
		// Cast bool false to empty string.
		$json = (string) json_encode( $statistics->json, JSON_UNESCAPED_SLASHES );
		$sql  = $wpdb->prepare(
			$sql, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$statistics->form_uid,
			$json,
			$statistics->created_utc->format( 'Y-m-d H:i:s' ),
			$json
		);
		return (bool) $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
}
