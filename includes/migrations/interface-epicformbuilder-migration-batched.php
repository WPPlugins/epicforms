<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A migration too large to finish inside one request.
 *
 * The runner calls step() repeatedly until it reports done or a time budget
 * expires; on expiry nothing is recorded and a one-off cron event resumes it.
 * Tracking progress is the migration's own job — typically a cursor in an
 * option it deletes when finished.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations
 */
interface Epicformbuilder_Migration_Batched extends Epicformbuilder_Migration {

	/**
	 * Performs one chunk of work.
	 *
	 * @since 1.0.0
	 *
	 * @throws Exception When the chunk cannot be completed.
	 *
	 * @return bool True when more work remains.
	 */
	public function step(): bool;
}
