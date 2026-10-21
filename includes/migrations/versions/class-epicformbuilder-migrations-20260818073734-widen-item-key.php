<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widens pending_values.item_key from varchar(191) to text.
 *
 * The activator has declared this column `text` since the hashed unique key
 * landed, so a fresh install is already correct. An upgraded site is not:
 * dbDelta widened nothing, because the column it found still satisfied the
 * old declaration, and the earlier migration only added item_key_hash and
 * moved uniq_item onto it.
 *
 * The consequence is narrow but real. Lookups keep working — put() and
 * release() both key off item_key_hash, which is computed from the full key
 * before insert — but the value STORED in item_key is truncated at 191
 * characters. That stored value is what get() hands back and what the
 * storage addons use to delete the object they recorded, so a cloud object
 * key longer than 191 characters is recorded in a form that can no longer
 * address the object it names.
 *
 * Rows already written under the narrow column stay truncated; the bytes are
 * gone and this migration cannot invent them. It stops the truncation for
 * everything written afterwards.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations/versions
 */
class Epicformbuilder_Migrations_20260818073734_Widen_Item_Key implements Epicformbuilder_Migration {

	use Epicformbuilder_Migrations_Chores;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function id(): string {
		return '20260818073734_widen_item_key';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function description(): string {
		return 'Widen the pending values item key so long cloud object keys are stored whole';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @throws RuntimeException When the column is missing, or the database
	 *                          refuses the change.
	 *
	 * @return void
	 */
	public function up(): void {
		global $wpdb;

		$table = $wpdb->prefix . Epicformbuilder_Tables::PENDING_VALUES;
		$type  = $this->column_type( $table, 'item_key' );

		if ( '' === $type ) {
			// Assert rather than assume: a missing column means the table
			// predates the pending-values work entirely, and silently
			// creating it here would hide that from whoever has to explain
			// it. Throwing leaves this migration pending, so it retries once
			// the table catches up.
			throw new RuntimeException( 'EpicForms migration: pending_values.item_key does not exist' );
		}

		if ( 0 === strpos( $type, 'text' ) ) {
			// Already widened — a fresh install, or this migration has run
			// before and the ledger insert did not commit. MODIFY COLUMN
			// rewrites the whole table, so skipping matters on a large one.
			return;
		}

		// No index covers item_key any more: the earlier migration moved
		// uniq_item onto item_key_hash, which is what makes widening to an
		// unindexable type possible at all.
		$this->modify_column( $table, 'item_key', 'text NOT NULL' );
	}
}
