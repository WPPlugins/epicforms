<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Moves pending_values' unique key onto the hashed item key.
 *
 * A dbDelta() run adds item_key_hash and widens item_key to text, but
 * leaves uniq_item on the old column list — it does not redefine an
 * existing same-named index. Without this step a site upgraded rather
 * than freshly installed keeps enforcing uniqueness on a truncated key,
 * so two long cloud object keys sharing their first 191 characters
 * collide and ON DUPLICATE KEY UPDATE overwrites a live row, orphaning
 * its object.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations/versions
 */
class Epicformbuilder_Migrations_20260817143000_Hash_Index_Item_Key implements Epicformbuilder_Migration {

	use Epicformbuilder_Migrations_Chores;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function id(): string {
		return '20260817143000_hash_index_item_key';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function description(): string {
		return 'Move the pending values unique key onto the hashed item key';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @throws RuntimeException When any step of the change is refused.
	 *
	 * @return void
	 */
	public function up(): void {
		global $wpdb;

		$table = $wpdb->prefix . Epicformbuilder_Tables::PENDING_VALUES;

		$this->add_column( $table, 'item_key_hash', "char(64) CHARACTER SET ascii NOT NULL DEFAULT ''" );

		// Backfill before the unique key lands: rows written under the old
		// shape have an empty hash, and more than one empty would collide.
		// Issued through chore_write() rather than $wpdb->query() directly,
		// for the reason given in that method: a discarded return value turns
		// a failed backfill into a migration that gets recorded as applied.
		// Failing here matters even though the ADD UNIQUE INDEX below would
		// usually catch the consequence — with a single un-hashed row there
		// is nothing to collide with, so the index would be created happily
		// over a permanently wrong empty hash.
		$this->chore_write(
			"UPDATE `{$table}` SET item_key_hash = SHA2(item_key, 256) WHERE item_key_hash = ''",
			'backfill item_key_hash',
			$table
		);

		$this->drop_index( $table, 'uniq_item' );
		$this->add_index( $table, 'uniq_item', [ 'submission_uid', 'field_id', 'item_key_hash' ], true );
	}
}
