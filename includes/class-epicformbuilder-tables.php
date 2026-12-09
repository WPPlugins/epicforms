<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The custom database tables owned by the plugin.
 *
 * These names are needed in three places that create and destroy the tables:
 * activation, site deletion on multisite, and uninstall. Uninstall runs with
 * the plugin itself unloaded, so this file deliberately has no dependencies
 * and can be required on its own.
 *
 * @since      1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes
 */
class Epicformbuilder_Tables {

	/**
	 * What last happened to each form action of each submission (since 1.2.0).
	 */
	public const ACTION_LOG = 'epicforms_action_log';

	public const EXPORTS = 'epicforms_exports';

	public const FORM_DRAFTS = 'epicforms_form_drafts';

	public const FORMS = 'epicforms_forms';

	public const MIGRATIONS = 'epicforms_migrations';

	/**
	 * Settings of owners other than '' (since 1.6.0; created by the owner
	 * migration).
	 */
	public const OWNER_SETTINGS = 'epicforms_owner_settings';

	public const PENDING_VALUES = 'epicforms_pending_values';

	public const STATISTICS = 'epicforms_statistics';

	public const SUBMISSIONS = 'epicforms_submissions';

	/**
	 * Every table the plugin owns, without a site prefix.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	public const ALL = [
		self::ACTION_LOG,
		self::EXPORTS,
		self::FORM_DRAFTS,
		self::FORMS,
		self::MIGRATIONS,
		self::OWNER_SETTINGS,
		self::PENDING_VALUES,
		self::STATISTICS,
		self::SUBMISSIONS,
	];

	/**
	 * The tables whose rows belong to an owner: every table but the
	 * install-wide migrations ledger, plus the owner settings.
	 *
	 * @since 1.6.0
	 * @var string[]
	 */
	public const OWNED = [
		self::ACTION_LOG,
		self::EXPORTS,
		self::FORM_DRAFTS,
		self::FORMS,
		self::OWNER_SETTINGS,
		self::PENDING_VALUES,
		self::STATISTICS,
		self::SUBMISSIONS,
	];

	/**
	 * Returns every table name for a single site.
	 *
	 * @since 1.0.0
	 *
	 * @param string $prefix Table prefix of the site the tables belong to,
	 *                       such as $wpdb->prefix or
	 *                       $wpdb->get_blog_prefix( $site_id ).
	 *
	 * @return string[] Prefixed table names.
	 */
	public static function all_prefixed( string $prefix ): array {
		return array_map(
			static function ( $table ) use ( $prefix ) {
				return $prefix . $table;
			},
			self::ALL
		);
	}
}
