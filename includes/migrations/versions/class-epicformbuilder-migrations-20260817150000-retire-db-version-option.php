<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes the option the previous upgrader used to track schema version.
 *
 * That upgrader is gone, replaced by this migration ledger, so the option
 * it kept comparing against is now dead weight.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations/versions
 */
class Epicformbuilder_Migrations_20260817150000_Retire_Db_Version_Option implements Epicformbuilder_Migration {

	use Epicformbuilder_Migrations_Chores;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function id(): string {
		return '20260817150000_retire_db_version_option';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function description(): string {
		return 'Remove the option the previous upgrader used';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function up(): void {
		delete_option( 'epicforms_db_version' );
	}
}
