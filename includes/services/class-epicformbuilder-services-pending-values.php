<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-tables.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-submission-token.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/class-epicformbuilder-services-submission-merge.php';

/**
 * Values the server established while a submission was still being prepared.
 *
 * A row here is a fact the server owns: an object it finished uploading, an
 * order it created. The browser is never the source of these values, only a
 * selector among them.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Pending_Values {

	/**
	 * Records one attested item.
	 *
	 * Takes the verified token rather than a bare UID so that the type itself
	 * is evidence the caller checked the signature.
	 *
	 * Writes are INSERT ... ON DUPLICATE KEY UPDATE because parallel uploads
	 * call this concurrently for the same submission.
	 *
	 * Also rejects (returns false) when `$field_id` does not name a field in
	 * the form the token was issued for, or that field's component type has
	 * not registered itself via the `epicforms_attesting_components` filter.
	 * Without this, an addon bug or a forged request could record a pending
	 * value for a field the form doesn't contain, or for a component nothing
	 * ever treats as attested — a value that would then sit unreachable by
	 * the merge (§7.2 only classifies fields the form still has) until the
	 * cron purge released it.
	 *
	 * @since 1.0.0
	 *
	 * @param Epicformbuilder_Models_Submission_Token $token    Verified token.
	 * @param string                                  $field_id Field the item belongs to.
	 * @param string                                  $item_key Identity of the item, '' for single-valued fields.
	 * @param array                                   $value    Value to record.
	 * @param array                                   $meta     Additional data for the writing addon.
	 *
	 * @return bool False when the field is not an attesting field of this form, or the submission is already at its item cap.
	 */
	public static function put(
		Epicformbuilder_Models_Submission_Token $token,
		string $field_id,
		string $item_key,
		array $value,
		array $meta = []
	): bool {
		global $wpdb;

		if ( ! self::field_may_attest( $token->form_uid, $field_id ) ) {
			return false;
		}

		$table = $wpdb->prefix . Epicformbuilder_Tables::PENDING_VALUES;

		/**
		 * Filters how many items one submission may record.
		 *
		 * Tokens are free to mint, so this bounds how much a single one can
		 * accumulate. Updating an item already recorded is always allowed.
		 *
		 * @since 1.0.0
		 *
		 * @param int $max Maximum rows per submission.
		 */
		$max = (int) apply_filters( 'epicforms_pending_values_max_items', 50 );

		$item_key_hash = hash( 'sha256', $item_key );

		$exists_sql = "
			SELECT COUNT(*) FROM {$table}
			WHERE submission_uid = %s AND field_id = %s AND item_key_hash = %s
		";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$exists_query = $wpdb->prepare( $exists_sql, $token->uid, $field_id, $item_key_hash );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$exists = (int) $wpdb->get_var( $exists_query );

		if ( 0 === $exists ) {
			$total_sql = "SELECT COUNT(*) FROM {$table} WHERE submission_uid = %s";
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$total_query = $wpdb->prepare( $total_sql, $token->uid );
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$total = (int) $wpdb->get_var( $total_query );

			if ( $total >= $max ) {
				return false;
			}
		}

		$sql = "
			INSERT INTO {$table}
				(submission_uid, form_uid, field_id, item_key, item_key_hash, value, meta, created_utc, expires_utc)
			VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s)
			ON DUPLICATE KEY UPDATE value = VALUES(value), meta = VALUES(meta)
		";

		$query = $wpdb->prepare(
			$sql, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$token->uid,
			$token->form_uid,
			$field_id,
			$item_key,
			$item_key_hash,
			wp_json_encode( $value ),
			wp_json_encode( $meta ),
			gmdate( 'Y-m-d H:i:s' ),
			$token->expires_utc()
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return false !== $wpdb->query( $query );
	}

	/**
	 * Returns every recorded item for a submission.
	 *
	 * @since 1.0.0
	 *
	 * @param string $submission_uid Submission UID.
	 *
	 * @return array field_id => item_key => [ 'value' => array, 'meta' => array ]
	 */
	public static function get( string $submission_uid ): array {
		global $wpdb;

		$table = $wpdb->prefix . Epicformbuilder_Tables::PENDING_VALUES;

		$sql = "SELECT field_id, item_key, value, meta FROM {$table} WHERE submission_uid = %s";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, $submission_uid );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $query, ARRAY_A );

		$out = [];

		foreach ( (array) $rows as $row ) {
			$out[ $row['field_id'] ][ $row['item_key'] ] = [
				'value' => self::decode( $row['value'] ),
				'meta'  => self::decode( $row['meta'] ),
			];
		}

		return $out;
	}

	/**
	 * Recorded items as `epicforms_pending_values_released` hands them to
	 * listeners.
	 *
	 * @since 1.3.0
	 *
	 * @param array $pending field_id => item_key => [ 'value', 'meta' ], as get() returns it.
	 *
	 * @return array Each [ 'field_id', 'item_key', 'value', 'meta' ].
	 */
	public static function items( array $pending ): array {
		$items = [];

		foreach ( $pending as $field_id => $rows ) {
			foreach ( (array) $rows as $item_key => $row ) {
				$items[] = [
					'field_id' => (string) $field_id,
					'item_key' => (string) $item_key,
					'value'    => $row['value'] ?? [],
					'meta'     => $row['meta'] ?? [],
				];
			}
		}

		return $items;
	}

	/**
	 * Returns every recorded item for a submission and deletes the rows.
	 *
	 * @since 1.0.0
	 *
	 * @param string $submission_uid Submission UID.
	 *
	 * @return array Same shape as get().
	 */
	public static function consume( string $submission_uid ): array {
		global $wpdb;

		$values = self::get( $submission_uid );

		$table = $wpdb->prefix . Epicformbuilder_Tables::PENDING_VALUES;

		$sql = "DELETE FROM {$table} WHERE submission_uid = %s";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, $submission_uid );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( $query );

		return $values;
	}

	/**
	 * Deletes exactly one recorded row, chosen by submission, field and item key.
	 *
	 * The on-demand counterpart to consume() and purge_expired(): those release
	 * every row for a submission at once (at submission time, or once expired),
	 * this releases a single row the moment a visitor removes a file from the
	 * picker before ever submitting — otherwise a per-field count check stays
	 * monotonic for the life of the token and never frees the slot back up.
	 *
	 * Scoping is the security property here: the row is addressed by all three
	 * of submission_uid, field_id and item_key together, so a caller holding
	 * one token can never reach a row belonging to another. A row that does
	 * not match is a no-op returning false, never an error — an error would
	 * let a caller distinguish "no such item" from "that item belongs to
	 * someone else".
	 *
	 * Emits `epicforms_pending_values_released` in the same shape consume()
	 * does, so the storage addons' existing listeners delete the underlying
	 * file or object without any addon-side change.
	 *
	 * @since 1.0.0
	 *
	 * @param string $submission_uid Submission the caller was verified for.
	 * @param string $field_id       Field the item belongs to.
	 * @param string $item_key       Identity of the item to release.
	 *
	 * @return bool Whether a row was actually removed.
	 */
	public static function release( string $submission_uid, string $field_id, string $item_key ): bool {
		global $wpdb;

		$table = $wpdb->prefix . Epicformbuilder_Tables::PENDING_VALUES;

		$item_key_hash = hash( 'sha256', $item_key );

		$select_sql = "
			SELECT value, meta FROM {$table}
			WHERE submission_uid = %s AND field_id = %s AND item_key_hash = %s
		";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$select_query = $wpdb->prepare( $select_sql, $submission_uid, $field_id, $item_key_hash );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$row = $wpdb->get_row( $select_query, ARRAY_A );

		if ( null === $row ) {
			return false;
		}

		$delete_sql = "
			DELETE FROM {$table}
			WHERE submission_uid = %s AND field_id = %s AND item_key_hash = %s
		";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$delete_query = $wpdb->prepare( $delete_sql, $submission_uid, $field_id, $item_key_hash );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$deleted = $wpdb->query( $delete_query );

		if ( empty( $deleted ) ) {
			// Lost a race with another caller releasing the same row between
			// the SELECT above and this DELETE. That other caller already
			// fired the action for it; firing it again here would tell an
			// addon to delete the same object twice.
			return false;
		}

		/** This action is documented in includes/handlers/class-epicformbuilder-handlers-rest-api-form-submission-create.php */
		do_action(
			'epicforms_pending_values_released',
			[
				[
					'field_id' => $field_id,
					'item_key' => $item_key,
					'value'    => self::decode( $row['value'] ),
					'meta'     => self::decode( $row['meta'] ),
				],
			],
			$submission_uid
		);

		return true;
	}

	/**
	 * Deletes rows past their expiry.
	 *
	 * Returns what it removed so the caller can tell addons to release the
	 * underlying resources — an S3 object, an uncaptured order.
	 *
	 * @since 1.0.0
	 *
	 * @param int $limit Maximum rows to remove in one pass.
	 *
	 * @return array Deleted rows, each with decoded value and meta.
	 */
	public static function purge_expired( int $limit = 200 ): array {
		global $wpdb;

		$table = $wpdb->prefix . Epicformbuilder_Tables::PENDING_VALUES;

		$sql = "
			SELECT id, submission_uid, form_uid, field_id, item_key, value, meta
			FROM {$table}
			WHERE expires_utc < %s
			ORDER BY id ASC
			LIMIT %d
		";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( $sql, gmdate( 'Y-m-d H:i:s' ), $limit );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $query, ARRAY_A );

		if ( empty( $rows ) ) {
			return [];
		}

		$ids          = array_map( 'intval', wp_list_pluck( $rows, 'id' ) );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one %d per id, built above.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ({$placeholders})", $ids ) );

		$decoded = [];

		foreach ( $rows as $row ) {
			$row['value'] = self::decode( $row['value'] );
			$row['meta']  = self::decode( $row['meta'] );
			$decoded[]    = $row;
		}

		return $decoded;
	}

	/**
	 * Decodes a stored JSON column back into an array.
	 *
	 * @since 1.0.0
	 *
	 * @param string|null $json Stored JSON.
	 *
	 * @return array
	 */
	private static function decode( $json ): array {
		$decoded = json_decode( (string) $json, true );

		return is_array( $decoded ) ? $decoded : [];
	}

	/**
	 * Whether `$field_id` exists in `$form_uid` and is of a component type
	 * that has registered as attesting.
	 *
	 * Spec §6.3: "A pending value for a field the form does not contain is
	 * rejected." This is put()'s only authorisation check — nothing upstream
	 * of it confirms the field is real or attesting before writing a row.
	 *
	 * @since 1.0.0
	 *
	 * @param string $form_uid Form the token was issued for.
	 * @param string $field_id Field the caller wants to record a value for.
	 *
	 * @return bool
	 */
	private static function field_may_attest( string $form_uid, string $field_id ): bool {
		$form_repository = new Epicformbuilder_Repositories_Forms( new Epicformbuilder_Factories_Form() );
		$form            = $form_repository->get( $form_uid );

		if ( Epicformbuilder_Models_No_Form::class === get_class( $form ) ) {
			return false;
		}

		$component = null;

		foreach ( (array) $form->json->steps as $step ) {
			foreach ( (array) $step->fields as $field ) {
				if ( $field_id === (string) $field->id ) {
					$component = (string) $field->component;
					break 2;
				}
			}
		}

		if ( null === $component ) {
			return false;
		}

		$attesting = Epicformbuilder_Services_Submission_Merge::attesting_components();

		return isset( $attesting[ $component ] );
	}
}
