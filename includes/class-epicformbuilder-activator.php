<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fired during plugin activation
 *
 * @link       https://epicformbuilder.com
 * @since      1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes
 */

require_once ABSPATH . 'wp-admin/includes/upgrade.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-uploads.php';
require_once __DIR__ . '/class-epicformbuilder-tables.php';

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes
 * @author     Epic Solitions Ltd <support@epicformbuilder.com>
 */
class Epicformbuilder_Activator {

	/**
	 * Creates the plugin's tables and uploads directories.
	 *
	 * On a network activation every site in the network is set up, so the
	 * caller must pass the $network_wide flag WordPress hands to the
	 * activation hook: the plugin's own active-for-network state cannot be
	 * inspected reliably from here.
	 *
	 * @since    1.0.0
	 *
	 * @param bool $network_wide Whether the plugin is being activated for every
	 *                           site in a multisite network.
	 */
	public static function activate( $network_wide = false ) {
		global $wpdb;

		if ( is_multisite() && $network_wide ) {
			$site_ids = get_sites(
				[
					'fields'                 => 'ids',
					'number'                 => 0,
					'update_site_meta_cache' => false,
				]
			);

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( $site_id );
				// Create the tables for each site.
				self::process_activation( $wpdb );
				restore_current_blog();
			}
		} else {
			self::process_activation( $wpdb );
		}
	}

	/**
	 * Creates the tables and options of the current site.
	 *
	 * @param wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return void
	 */
	private static function process_activation( $wpdb ) {
		/* Create Plugin Database Tables */
		self::create_table_action_log( $wpdb );
		self::create_table_exports( $wpdb );
		self::create_table_form_drafts( $wpdb );
		self::create_table_forms( $wpdb );
		self::create_table_owner_settings( $wpdb );
		self::create_table_pending_values( $wpdb );
		self::create_table_statistics( $wpdb );
		self::create_table_submissions( $wpdb );
		self::mark_owner_columns_ready( $wpdb );

		/* Prefill Database With Default Data */
		self::insert_default_data( $wpdb );

		// The email failure notice's option, autoloaded (since 1.2.0).
		add_option(
			'epicforms_action_failures',
			[
				'rows'   => [],
				'latest' => null,
			],
			'',
			true
		);

		// A fresh install already has the current schema, so the history that
		// produced it must be recorded as done rather than replayed — at best
		// wasted work, at worst destructive.
		Epicformbuilder_Migrations_Runner::stamp_all();

		self::prepare_uploads_directory();

		// The form page links need fresh rewrite rules; the next request flushes them on `wp_loaded` (since 1.3.0).
		delete_option( 'epicforms_rewrite_version' );

		// A site with no forms gets a contact form to start from (since 1.6.0). Never throws.
		Epicformbuilder_Services_Starter_Form::ensure();
	}

	/**
	 * What last happened to each form action of each submission: an email
	 * sent, failed or skipped, an add-on's webhook or alert result. One row
	 * per submission and action; no recipient addresses.
	 *
	 * Upgraded sites get it from
	 * Epicformbuilder_Migrations_20261108150000_Add_Action_Log_Table.
	 *
	 * @since 1.2.0
	 *
	 * @param wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return void
	 */
	private static function create_table_action_log( $wpdb ) {
		$table_name      = $wpdb->prefix . Epicformbuilder_Tables::ACTION_LOG;
		$charset_collate = $wpdb->get_charset_collate();
		$sql             = "
			CREATE TABLE {$table_name} (
				submission_uid varchar(40) NOT NULL DEFAULT '',
				action_id varchar(64) NOT NULL DEFAULT '',
				component varchar(64) NOT NULL DEFAULT '',
				status varchar(32) NOT NULL DEFAULT '',
				reason text,
				attempts smallint(5) unsigned NOT NULL DEFAULT 0,
				last_attempt_utc datetime NOT NULL,
				owner varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '',
			PRIMARY KEY  (submission_uid,action_id),
			KEY status (status)
			) ENGINE=InnoDB {$charset_collate};
		";
		dbDelta( $sql );
	}

	/**
	 * Creates or updates the exports table.
	 *
	 * @param wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return void
	 */
	private static function create_table_exports( $wpdb ) {
		$table_name      = $wpdb->prefix . Epicformbuilder_Tables::EXPORTS;
		$charset_collate = $wpdb->get_charset_collate();
		$sql             = "
			CREATE TABLE {$table_name} (
				uid varchar(40) NOT NULL DEFAULT '',
				form_uid varchar(40) NOT NULL DEFAULT '',
				from_utc datetime NOT NULL,
				to_utc datetime NOT NULL,
				file varchar(255) DEFAULT NULL,
				items int(11) NOT NULL,
				status tinyint(4) NOT NULL,
				started_utc datetime NOT NULL,
				finished_utc datetime DEFAULT NULL,
				owner varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '',
			PRIMARY KEY  (uid)
			) ENGINE=InnoDB {$charset_collate};
		";
		dbDelta( $sql );
	}

	/**
	 * Creates or updates the form drafts table.
	 *
	 * @param wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return void
	 */
	private static function create_table_form_drafts( $wpdb ) {
		$table_name      = $wpdb->prefix . Epicformbuilder_Tables::FORM_DRAFTS;
		$charset_collate = $wpdb->get_charset_collate();
		$sql             = "
			CREATE TABLE {$table_name} (
				uid varchar(40) NOT NULL DEFAULT '',
				json longtext NOT NULL,
				is_deleted tinyint(1) NOT NULL DEFAULT 0,
				accepting_entries tinyint(1) NOT NULL DEFAULT 1,
				created_utc datetime NOT NULL,
				updated_utc datetime NOT NULL,
				owner varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '',
			PRIMARY KEY  (uid),
			KEY owner_updated (owner,is_deleted,updated_utc)
			) ENGINE=InnoDB {$charset_collate};
		";
		dbDelta( $sql );
	}

	/**
	 * Creates or updates the published forms table.
	 *
	 * @param wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return void
	 */
	private static function create_table_forms( $wpdb ) {
		$table_name      = $wpdb->prefix . Epicformbuilder_Tables::FORMS;
		$charset_collate = $wpdb->get_charset_collate();
		$sql             = "
			CREATE TABLE {$table_name} (
				uid varchar(40) NOT NULL DEFAULT '',
				revision smallint(4) NOT NULL DEFAULT 1,
				json longtext NOT NULL,
				is_deleted tinyint(1) NOT NULL DEFAULT 0,
				created_utc datetime NOT NULL,
				updated_utc datetime NOT NULL,
				owner varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '',
			PRIMARY KEY  (uid,revision),
			KEY owner_uid (owner,uid,revision)
			) ENGINE=InnoDB {$charset_collate};
		";
		dbDelta( $sql );
	}

	/**
	 * The settings of owners other than '', one row per owner and name.
	 *
	 * Upgraded sites get it from
	 * Epicformbuilder_Migrations_20261201090000_Add_Owner_Columns.
	 *
	 * @since 1.6.0
	 *
	 * @param wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return void
	 */
	private static function create_table_owner_settings( $wpdb ) {
		$table_name      = $wpdb->prefix . Epicformbuilder_Tables::OWNER_SETTINGS;
		$charset_collate = $wpdb->get_charset_collate();
		$sql             = "
			CREATE TABLE {$table_name} (
				owner varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '',
				name varchar(191) NOT NULL DEFAULT '',
				value longtext NOT NULL,
			PRIMARY KEY  (owner,name)
			) ENGINE=InnoDB {$charset_collate};
		";
		dbDelta( $sql );
	}

	/**
	 * Values the server established before a submission existed.
	 *
	 * One row per item — an uploaded object, a payment order — rather than a
	 * JSON blob per submission, because parallel uploads write concurrently
	 * and a read-modify-write on a shared blob loses rows.
	 *
	 * @param wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return void
	 */
	private static function create_table_pending_values( $wpdb ) {
		$table_name      = $wpdb->prefix . Epicformbuilder_Tables::PENDING_VALUES;
		$charset_collate = $wpdb->get_charset_collate();
		$sql             = "
			CREATE TABLE {$table_name} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				submission_uid varchar(40) NOT NULL DEFAULT '',
				form_uid varchar(40) NOT NULL DEFAULT '',
				field_id varchar(40) NOT NULL DEFAULT '',
				item_key text NOT NULL,
				item_key_hash char(64) CHARACTER SET ascii NOT NULL DEFAULT '',
				value longtext NOT NULL,
				meta longtext,
				created_utc datetime NOT NULL,
				expires_utc datetime NOT NULL,
				owner varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_item (submission_uid,field_id,item_key_hash),
			KEY idx_expiry (expires_utc)
			) ENGINE=InnoDB {$charset_collate};
		";
		dbDelta( $sql );
	}

	/**
	 * Creates or updates the statistics table.
	 *
	 * @param wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return void
	 */
	private static function create_table_statistics( $wpdb ) {
		$table_name      = $wpdb->prefix . Epicformbuilder_Tables::STATISTICS;
		$charset_collate = $wpdb->get_charset_collate();
		$sql             = "
			CREATE TABLE {$table_name} (
				form_uid varchar(40) NOT NULL DEFAULT '',
				json longtext NOT NULL,
				created_utc date NOT NULL,
				owner varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '',
			PRIMARY KEY  (form_uid,created_utc),
			KEY owner_created (owner,created_utc)
			) ENGINE=InnoDB {$charset_collate};
		";
		dbDelta( $sql );
	}

	/**
	 * Creates or updates the submissions table.
	 *
	 * @param wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return void
	 */
	private static function create_table_submissions( $wpdb ) {
		$table_name      = $wpdb->prefix . Epicformbuilder_Tables::SUBMISSIONS;
		$charset_collate = $wpdb->get_charset_collate();
		$sql             = "
			CREATE TABLE {$table_name} (
				uid varchar(40) NOT NULL DEFAULT '',
				form_uid varchar(40) NOT NULL DEFAULT '',
				revision smallint(4) NOT NULL DEFAULT 1,
				json longtext NOT NULL,
				is_deleted tinyint(1) NOT NULL DEFAULT 0,
				viewed_utc datetime DEFAULT NULL,
				anonymized_utc datetime DEFAULT NULL,
				spam_utc datetime DEFAULT NULL,
				spam_reason varchar(32) DEFAULT NULL,
				spam_files_kept_utc datetime DEFAULT NULL,
				user_id bigint(20) unsigned DEFAULT NULL,
				email varchar(191) DEFAULT NULL,
				over_limit_utc datetime DEFAULT NULL,
				created_utc datetime NOT NULL,
				serial_monthly_form_total smallint(6) DEFAULT NULL,
				serial_monthly_total smallint(6) DEFAULT NULL,
				owner varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '',
			PRIMARY KEY  (uid),
			KEY form_uid (form_uid),
			KEY spam_utc (spam_utc),
			KEY form_user (form_uid,user_id),
			KEY form_email (form_uid,email),
			KEY form_created (form_uid,created_utc),
			KEY owner_created (owner,created_utc),
			KEY owner_spam (owner,spam_utc)
			) ENGINE=InnoDB {$charset_collate};
		";
		dbDelta( $sql );
	}

	/**
	 * Records the tables that now have the owner column, so queries scope by
	 * owner (since 1.6.0). A table whose column dbDelta could not add stays
	 * unmarked. Nothing retries the ALTER (stamp_all() records the owner
	 * migration as applied), but Epicformbuilder_Db::owner_ready() heals
	 * itself: while a table is unmarked it checks SHOW COLUMNS once per
	 * request and marks the table once the column exists.
	 *
	 * @param wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return void
	 */
	private static function mark_owner_columns_ready( $wpdb ) {
		foreach ( Epicformbuilder_Tables::OWNED as $table ) {
			$column = $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $wpdb->prefix . $table, 'owner' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A schema check.

			if ( null !== $column ) {
				Epicformbuilder_Db::mark_owner_ready( $table );
			}
		}
	}

	/**
	 * Inserts default rows; there are none.
	 *
	 * @param wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return void
	 */
	private static function insert_default_data( $wpdb ) {
	}

	/**
	 * Create the plugin uploads directories and protect them from the web
	 *
	 * Protecting the legacy wp-content/uploads/epicformbuilder/ directory
	 * here, rather than only the current one, reaches installs that have
	 * been running since before uploads moved under
	 * Epicformbuilder_Services_Uploads::base_dir(). This only runs on
	 * activation now; an already-active install that needs it re-run gets
	 * there via a migration, not this method.
	 *
	 * @return void
	 */
	private static function prepare_uploads_directory() {
		Epicformbuilder_Services_Uploads::ensure_protected();
		Epicformbuilder_Services_Uploads::protect_legacy_directory();
	}
}
