<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds submissions.anonymized_utc for sites upgraded rather than installed.
 *
 * The GDPR erasure lookup filters on `anonymized_utc IS NULL`, but the
 * column was only added by declaring it in the activator's CREATE TABLE
 * statement. That grows the column on a fresh install, and on the test
 * database because the PHPUnit suite calls Epicformbuilder_Activator::
 * activate() directly — but register_activation_hook() fires solely on
 * activation, never on a plugin update. Every already-active site upgrading
 * to the release that shipped the column never runs the activator again, so
 * it never gets the column, and the GDPR lookup's `WHERE anonymized_utc IS
 * NULL` fails outright with "Unknown column" on precisely the sites that
 * have submissions to erase.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations/versions
 */
class Epicformbuilder_Migrations_20260909091500_Add_Anonymized_Utc_Column implements Epicformbuilder_Migration {

	use Epicformbuilder_Migrations_Chores;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function id(): string {
		return '20260909091500_add_anonymized_utc_column';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function description(): string {
		return 'Add the submissions anonymized_utc column for upgraded sites';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @throws RuntimeException When the column is absent but cannot be added.
	 *
	 * @return void
	 */
	public function up(): void {
		global $wpdb;

		$table = $wpdb->prefix . Epicformbuilder_Tables::SUBMISSIONS;

		$this->add_column( $table, 'anonymized_utc', 'datetime DEFAULT NULL' );
	}
}
