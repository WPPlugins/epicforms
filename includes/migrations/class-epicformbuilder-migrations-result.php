<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outcome of one migration run.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/migrations
 */
class Epicformbuilder_Migrations_Result {

	/**
	 * Migrations applied successfully.
	 *
	 * @var int
	 */
	public $applied = 0;

	/**
	 * Migrations that threw.
	 *
	 * @var int
	 */
	public $failed = 0;

	/**
	 * Migrations not attempted, because the lock was held.
	 *
	 * @var int
	 */
	public $skipped = 0;

	/**
	 * Failure detail: plugin, id and message per failed migration.
	 *
	 * @var array<int, array<string, string>>
	 */
	public $errors = [];
}
