<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates the per-submission action log on upgraded sites.
 *
 * One row per submission and form action, holding what last happened to
 * it: an email handed to the mail server, failed (with a reason that holds
 * no addresses) or skipped, or an add-on's result for its own action. The
 * dashboard's entry page lists these rows; the failure notice counts
 * failures through the `epicforms_action_failures` option (added here,
 * empty and autoloaded), not this table.
 *
 * Fresh installs get the same shape from the activator. Until this has run,
 * Epicformbuilder_Repositories_Action_Log::table_exists() is false: nothing
 * is recorded and entries show no status, as before this release.
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations/versions
 */
class Epicformbuilder_Migrations_20261108150000_Add_Action_Log_Table implements Epicformbuilder_Migration {

	use Epicformbuilder_Migrations_Chores;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function id(): string {
		return '20261108150000_add_action_log_table';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.2.0
	 *
	 * @return string
	 */
	public function description(): string {
		return 'Add the per-submission action log table';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.2.0
	 *
	 * @throws RuntimeException When the table cannot be created.
	 *
	 * @return void
	 */
	public function up(): void {
		global $wpdb;

		$table           = $wpdb->prefix . Epicformbuilder_Tables::ACTION_LOG;
		$charset_collate = $wpdb->get_charset_collate();

		// IF NOT EXISTS keeps a second run harmless.
		$this->chore_write(
			"CREATE TABLE IF NOT EXISTS `{$table}` (
				submission_uid varchar(40) NOT NULL DEFAULT '',
				action_id varchar(64) NOT NULL DEFAULT '',
				component varchar(64) NOT NULL DEFAULT '',
				status varchar(32) NOT NULL DEFAULT '',
				reason text,
				attempts smallint(5) unsigned NOT NULL DEFAULT 0,
				last_attempt_utc datetime NOT NULL,
				PRIMARY KEY (submission_uid,action_id),
				KEY status (status)
			) ENGINE=InnoDB {$charset_collate}",
			'create table',
			$table
		);

		// The failure notice's option, autoloaded, so admin pages never
		// look it up with a query of their own (add_option keeps one that exists).
		add_option(
			'epicforms_action_failures',
			[
				'rows'   => [],
				'latest' => null,
			],
			'',
			true
		);

		// This request may already have looked for the table.
		if ( class_exists( 'Epicformbuilder_Repositories_Action_Log' ) ) {
			Epicformbuilder_Repositories_Action_Log::reset_table_cache();
		}
	}
}
