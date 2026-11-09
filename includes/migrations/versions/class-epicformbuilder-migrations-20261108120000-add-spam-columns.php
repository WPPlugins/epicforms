<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the spam folder columns to submissions on upgraded sites.
 *
 * Suspected spam is stored like any other submission, flagged by
 * `spam_utc` (when it went to the spam folder) and `spam_reason` (why).
 * `spam_files_kept_utc` records that removing the entry failed because an
 * uploaded file could not be deleted, which takes it out of the retention
 * purge until the owner retries. The `spam_utc` index serves the spam
 * folder count and the purge's age scan.
 *
 * Fresh installs get the same shape from the activator. Until this has run,
 * Epicformbuilder_Repositories_Submissions::spam_columns_exist() is false
 * and every submission goes to the inbox as before.
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations/versions
 */
class Epicformbuilder_Migrations_20261108120000_Add_Spam_Columns implements Epicformbuilder_Migration {

	use Epicformbuilder_Migrations_Chores;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function id(): string {
		return '20261108120000_add_spam_columns';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function description(): string {
		return 'Add the submissions spam folder columns';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.2.0
	 *
	 * @throws RuntimeException When a column or the index is absent but cannot be added.
	 *
	 * @return void
	 */
	public function up(): void {
		global $wpdb;

		$table = $wpdb->prefix . Epicformbuilder_Tables::SUBMISSIONS;

		$this->add_column( $table, 'spam_utc', 'datetime DEFAULT NULL' );
		$this->add_column( $table, 'spam_reason', 'varchar(32) DEFAULT NULL' );
		$this->add_column( $table, 'spam_files_kept_utc', 'datetime DEFAULT NULL' );
		$this->add_index( $table, 'spam_utc', [ 'spam_utc' ] );

		// Columns this request may already have looked for.
		if ( class_exists( 'Epicformbuilder_Repositories_Submissions' ) ) {
			Epicformbuilder_Repositories_Submissions::reset_spam_column_cache();
		}
	}
}
