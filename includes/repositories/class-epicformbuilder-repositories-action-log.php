<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-repository.php';
require_once __DIR__ . '/../class-epicformbuilder-tables.php';

/**
 * Rows of the per-submission action log: one per submission and form
 * action, holding what last happened to that action (an email sent, failed
 * or skipped, an add-on's webhook or alert result).
 *
 * The table may not exist yet on a site whose migrations have not run, so
 * every method checks {@see self::table_exists()} first and does nothing
 * (or reads nothing) without it. Since 1.6.0 every method reads and writes
 * the current owner's rows only (see Epicformbuilder_Db).
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/repositories
 */
class Epicformbuilder_Repositories_Action_Log implements Epicformbuilder_Repository {

	/**
	 * Longest reason kept, in characters.
	 *
	 * @var int
	 */
	public const REASON_MAX = 500;

	/**
	 * Cached per-request result of {@see self::table_exists()}.
	 *
	 * @var bool|null
	 */
	private static ?bool $table_exists = null;

	/**
	 * The prefixed table name.
	 *
	 * @return string
	 */
	public static function table(): string {
		global $wpdb;

		return $wpdb->prefix . Epicformbuilder_Tables::ACTION_LOG;
	}

	/**
	 * Whether the action log table exists yet. Cached for the request.
	 *
	 * @return bool
	 */
	public static function table_exists(): bool {
		if ( null !== self::$table_exists ) {
			return self::$table_exists;
		}

		global $wpdb;

		$table = self::table();

		self::$table_exists = $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

		return self::$table_exists;
	}

	/**
	 * Clears the cached table check: on `switch_blog`, and after the
	 * migration that creates the table.
	 *
	 * @return void
	 */
	public static function reset_table_cache(): void {
		self::$table_exists = null;
	}

	/**
	 * One row, or null.
	 *
	 * @param string $submission_uid Submission UID.
	 * @param string $action_id      Form action id.
	 *
	 * @return array|null { submission_uid, action_id, component, status, reason, attempts, last_attempt_utc }
	 */
	public function find( string $submission_uid, string $action_id ): ?array {
		if ( ! self::table_exists() ) {
			return null;
		}

		$row = Epicformbuilder_Db::get_row( 'SELECT * FROM {epicforms_action_log} WHERE {owner} AND submission_uid = %s AND action_id = %s', [ $submission_uid, $action_id ] );

		return is_array( $row ) ? self::normalise( $row ) : null;
	}

	/**
	 * Every row of a submission, oldest first.
	 *
	 * @param string $submission_uid Submission UID.
	 *
	 * @return array[]
	 */
	public function for_submission( string $submission_uid ): array {
		if ( ! self::table_exists() ) {
			return [];
		}

		$rows = Epicformbuilder_Db::get_results( 'SELECT * FROM {epicforms_action_log} WHERE {owner} AND submission_uid = %s ORDER BY last_attempt_utc ASC, action_id ASC', [ $submission_uid ] );

		return array_map( [ self::class, 'normalise' ], is_array( $rows ) ? $rows : [] );
	}

	/**
	 * Writes the latest result of one action, replacing the one before.
	 *
	 * A row of another owner that holds the same submission and action is
	 * left alone, and the write reports false.
	 *
	 * @param string $submission_uid Submission UID.
	 * @param string $action_id      Form action id.
	 * @param string $component      Action component.
	 * @param string $status         Status.
	 * @param string $reason         Reason, already scrubbed.
	 * @param int    $attempts       Attempts to add: 1 for a send, 0 for a skip.
	 *
	 * @return bool
	 */
	public function upsert( string $submission_uid, string $action_id, string $component, string $status, string $reason, int $attempts ): bool {
		if ( ! self::table_exists() ) {
			return false;
		}

		$sql = 'INSERT INTO {epicforms_action_log} ({owner_col}submission_uid, action_id, component, status, reason, attempts, last_attempt_utc)
			VALUES ({owner_value}%s, %s, %s, %s, %s, %d, %s)
			ON DUPLICATE KEY UPDATE
				{set component},
				{set status},
				{set reason},
				{set attempts = attempts + VALUES(attempts)},
				{set last_attempt_utc}';

		$submission_uid = substr( $submission_uid, 0, 40 );
		$action_id      = substr( $action_id, 0, 64 );

		$written = Epicformbuilder_Db::query(
			$sql,
			[
				$submission_uid,
				$action_id,
				substr( $component, 0, 64 ),
				substr( $status, 0, 32 ),
				mb_substr( $reason, 0, self::REASON_MAX ),
				max( 0, $attempts ),
				gmdate( 'Y-m-d H:i:s' ),
			]
		);

		if ( false === $written ) {
			return false;
		}

		// Nothing changed: the same result again, or another owner's row
		// holds the key. Only the first is a success.
		return 0 !== $written || null !== $this->find( $submission_uid, $action_id );
	}

	/**
	 * Removes every row of a submission.
	 *
	 * @param string $submission_uid Submission UID.
	 *
	 * @return void
	 */
	public function delete_for_submission( string $submission_uid ): void {
		if ( ! self::table_exists() ) {
			return;
		}

		Epicformbuilder_Db::delete( Epicformbuilder_Tables::ACTION_LOG, [ 'submission_uid' => $submission_uid ] );
	}

	/**
	 * Typed row.
	 *
	 * @param array $row Database row.
	 *
	 * @return array
	 */
	private static function normalise( array $row ): array {
		return [
			'submission_uid'   => (string) $row['submission_uid'],
			'action_id'        => (string) $row['action_id'],
			'component'        => (string) $row['component'],
			'status'           => (string) $row['status'],
			'reason'           => (string) ( $row['reason'] ?? '' ),
			'attempts'         => (int) $row['attempts'],
			'last_attempt_utc' => (string) $row['last_attempt_utc'],
		];
	}
}
