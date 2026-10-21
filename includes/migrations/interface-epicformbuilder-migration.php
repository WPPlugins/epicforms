<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One upgrade step, applied at most once per site.
 *
 * A migration is any step a release needs taken on an existing install:
 * a schema change, a data backfill, a directory to create, an option to
 * rename, a cron event to retire. It is not restricted to SQL.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations
 */
interface Epicformbuilder_Migration {

	/**
	 * Immutable identity, unique within the contributing plugin.
	 *
	 * Timestamp-prefixed rather than version-numbered: versions get reused
	 * across branches, get bumped for unrelated reasons, and sort badly
	 * ('1.10' before '1.9'). Never change this once released — the ledger
	 * keys on it, so a changed id re-runs the migration everywhere.
	 *
	 * @since 1.0.0
	 *
	 * @return string e.g. '20260817143000_hash_index_item_key'.
	 */
	public function id(): string;

	/**
	 * One line describing what this does, for CLI output and the log.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function description(): string;

	/**
	 * Applies the step. Throws on failure.
	 *
	 * Must be idempotent: a process killed between this returning and the
	 * ledger row committing will run it again.
	 *
	 * @since 1.0.0
	 *
	 * @throws Exception When the step cannot be completed.
	 *
	 * @return void
	 */
	public function up(): void;
}
