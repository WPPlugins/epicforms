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
require_once __DIR__ . '/class-epicformbuilder-services-logger.php';

/**
 * Values the server established while a submission was still being prepared.
 *
 * A row here is a fact the server owns: an object it finished uploading, an
 * order it created. The browser is never the source of these values, only a
 * selector among them.
 *
 * Since 1.6.0 each row belongs to an owner (see Epicformbuilder_Db): every
 * method but purge_expired() reads and writes the current owner's rows only.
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
	 * @return bool False when the field is not an attesting field of this form, the submission is already at its item cap, or another owner's row holds the item.
	 */
	public static function put(
		Epicformbuilder_Models_Submission_Token $token,
		string $field_id,
		string $item_key,
		array $value,
		array $meta = []
	): bool {
		if ( ! self::field_may_attest( $token->form_uid, $field_id ) ) {
			return false;
		}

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

		$exists_sql = '
			SELECT COUNT(*) FROM {epicforms_pending_values}
			WHERE {owner} AND submission_uid = %s AND field_id = %s AND item_key_hash = %s
		';
		$exists     = (int) Epicformbuilder_Db::get_var( $exists_sql, [ $token->uid, $field_id, $item_key_hash ] );

		if ( 0 === $exists ) {
			$total = (int) Epicformbuilder_Db::get_var( 'SELECT COUNT(*) FROM {epicforms_pending_values} WHERE {owner} AND submission_uid = %s', [ $token->uid ] );

			if ( $total >= $max ) {
				return false;
			}
		}

		$sql = '
			INSERT INTO {epicforms_pending_values}
				({owner_col}submission_uid, form_uid, field_id, item_key, item_key_hash, value, meta, created_utc, expires_utc)
			VALUES ({owner_value}%s, %s, %s, %s, %s, %s, %s, %s, %s)
			ON DUPLICATE KEY UPDATE {set value}, {set meta}
		';

		$written = Epicformbuilder_Db::query(
			$sql,
			[
				$token->uid,
				$token->form_uid,
				$field_id,
				$item_key,
				$item_key_hash,
				wp_json_encode( $value ),
				wp_json_encode( $meta ),
				gmdate( 'Y-m-d H:i:s' ),
				$token->expires_utc(),
			]
		);

		if ( false === $written ) {
			return false;
		}

		// Nothing changed: the same value again, or another owner's row holds
		// the item. Only the first is a success.
		return 0 !== $written || 0 !== (int) Epicformbuilder_Db::get_var( $exists_sql, [ $token->uid, $field_id, $item_key_hash ] );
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
		$rows = Epicformbuilder_Db::get_results( 'SELECT field_id, item_key, value, meta FROM {epicforms_pending_values} WHERE {owner} AND submission_uid = %s', [ $submission_uid ] );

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
		$values = self::get( $submission_uid );

		Epicformbuilder_Db::delete( Epicformbuilder_Tables::PENDING_VALUES, [ 'submission_uid' => $submission_uid ] );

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
		$where = [
			'submission_uid' => $submission_uid,
			'field_id'       => $field_id,
			'item_key_hash'  => hash( 'sha256', $item_key ),
		];

		$row = Epicformbuilder_Db::get_row(
			'SELECT value, meta FROM {epicforms_pending_values} WHERE {owner} AND submission_uid = %s AND field_id = %s AND item_key_hash = %s',
			array_values( $where )
		);

		if ( null === $row ) {
			return false;
		}

		$deleted = Epicformbuilder_Db::delete( Epicformbuilder_Tables::PENDING_VALUES, $where );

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
	 * Deletes rows past their expiry, of every owner, and tells add-ons to
	 * release what they stood for (an S3 object, an uncaptured order).
	 *
	 * The rows are read and deleted across owners (one batch of at most
	 * $limit rows per call). Then `epicforms_pending_values_released` fires
	 * once per owner and submission, as that owner (since 1.6.0; before, the
	 * cron fired it), so listeners act for the right owner. The rows are
	 * already gone when they are told: a fatal in a listener can't make the
	 * purge loop forever on the same rows.
	 *
	 * @since 1.0.0
	 *
	 * @param int $limit Maximum rows to remove in one pass.
	 *
	 * @return array Deleted rows, each with decoded value and meta, and its owner.
	 */
	public static function purge_expired( int $limit = 200 ): array {
		$rows = (array) Epicformbuilder_Owner::across_owners(
			static function () use ( $limit ) {
				$sql = '
					SELECT id, submission_uid, form_uid, field_id, item_key, value, meta, {owner_select} AS row_owner
					FROM {epicforms_pending_values}
					WHERE {owner} AND expires_utc < %s
					ORDER BY id ASC
					LIMIT %d
				';

				$rows = Epicformbuilder_Db::get_results( $sql, [ gmdate( 'Y-m-d H:i:s' ), $limit ] );

				if ( empty( $rows ) ) {
					return [];
				}

				$ids          = array_map( 'intval', wp_list_pluck( $rows, 'id' ) );
				$placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );

				Epicformbuilder_Db::query( "DELETE FROM {epicforms_pending_values} WHERE {owner} AND id IN ({$placeholders})", $ids );

				return $rows;
			}
		);

		$decoded  = [];
		$released = [];

		foreach ( $rows as $row ) {
			$owner = (string) $row['row_owner'];
			unset( $row['row_owner'] );
			$row['owner'] = $owner;
			$row['value'] = self::decode( $row['value'] );
			$row['meta']  = self::decode( $row['meta'] );
			$decoded[]    = $row;

			$released[ $owner ][ (string) $row['submission_uid'] ][] = [
				'field_id' => $row['field_id'],
				'item_key' => $row['item_key'],
				'value'    => $row['value'],
				'meta'     => $row['meta'],
			];
		}

		foreach ( $released as $owner => $submissions ) {
			// One owner's failing listener (or a malformed stored owner, which
			// run_as() refuses) must not skip the releases of the others: the
			// rows are already deleted, so nothing would announce them again.
			try {
				Epicformbuilder_Owner::run_as(
					(string) $owner,
					static function () use ( $submissions ) {
						foreach ( $submissions as $submission_uid => $items ) {
							/** This action is documented in includes/handlers/class-epicformbuilder-handlers-rest-api-form-submission-create.php */
							do_action( 'epicforms_pending_values_released', $items, (string) $submission_uid );
						}
					}
				);
			} catch ( Throwable $e ) {
				Epicformbuilder_Services_Logger::log(
					sprintf( 'epicforms_pending_values_released failed for owner "%1$s": %2$s in %3$s:%4$d', $owner, $e->getMessage(), $e->getFile(), $e->getLine() ),
					Epicformbuilder_Services_Logger::LEVEL_ERROR
				);
			}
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
