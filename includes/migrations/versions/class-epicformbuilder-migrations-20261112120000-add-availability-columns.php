<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the form schedule and entry limit columns on upgraded sites.
 *
 * Entry limits count a form's stored entries per period and per person, so
 * submissions gain `user_id` and `email` (who sent it) and `over_limit_utc`,
 * with a `form_user`, `form_email` and `form_created` key each serving one of
 * those counts. A draft gains `accepting_entries`, the owner's switch for
 * pausing a form without touching its schedule; it defaults to on.
 *
 * Fresh installs get the same shape from the activator.
 *
 * @since 1.3.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations/versions
 */
class Epicformbuilder_Migrations_20261112120000_Add_Availability_Columns implements Epicformbuilder_Migration {

	use Epicformbuilder_Migrations_Chores;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.3.0
	 *
	 * @return string
	 */
	public function id(): string {
		return '20261112120000_add_availability_columns';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.3.0
	 *
	 * @return string
	 */
	public function description(): string {
		return 'Add the form schedule and entry limit columns';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.3.0
	 *
	 * @throws RuntimeException When a column or an index is absent but cannot be added.
	 *
	 * @return void
	 */
	public function up(): void {
		global $wpdb;

		$submissions = $wpdb->prefix . Epicformbuilder_Tables::SUBMISSIONS;
		$drafts      = $wpdb->prefix . Epicformbuilder_Tables::FORM_DRAFTS;

		$this->add_column( $submissions, 'user_id', 'bigint(20) unsigned DEFAULT NULL' );
		$this->add_column( $submissions, 'email', 'varchar(191) DEFAULT NULL' );
		$this->add_column( $submissions, 'over_limit_utc', 'datetime DEFAULT NULL' );
		$this->add_index( $submissions, 'form_user', [ 'form_uid', 'user_id' ] );
		$this->add_index( $submissions, 'form_email', [ 'form_uid', 'email' ] );
		$this->add_index( $submissions, 'form_created', [ 'form_uid', 'created_utc' ] );

		$this->add_column( $drafts, 'accepting_entries', 'tinyint(1) NOT NULL DEFAULT 1' );

		// Columns this request may already have looked for.
		Epicformbuilder_Repositories_Submissions::reset_limit_column_cache();
		Epicformbuilder_Repositories_Form_Drafts::reset_accepting_column_cache();
	}
}
