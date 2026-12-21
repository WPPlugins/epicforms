<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://epicformbuilder.com
 * @since      1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes
 */

require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-config-controller.php';
require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-forms-controller.php';
require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-form-page-controller.php';
require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-form-accepting-controller.php';
require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-forms-statistics-controller.php';
require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-statistics-controller.php';
require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-form-export-controller.php';
require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-submissions-controller.php';
require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-form-draft-controller.php';
require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-logs-controller.php';
require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-settings-controller.php';
require_once __DIR__ . '/../admin/class-epicformbuilder-rest-admin-ai-controller.php';
require_once __DIR__ . '/../public/class-epicformbuilder-rest-public-config-controller.php';
require_once __DIR__ . '/../public/class-epicformbuilder-rest-public-form-controller.php';

require_once __DIR__ . '/actions/class-epicformbuilder-actions-update-form-statistics-on-submission.php';
require_once __DIR__ . '/actions/class-epicformbuilder-actions-mark-submission-as-viewed.php';
require_once __DIR__ . '/actions/class-epicformbuilder-actions-send-owner-notification-email.php';
require_once __DIR__ . '/actions/class-epicformbuilder-actions-send-confirmation-email.php';
require_once __DIR__ . '/actions/class-epicformbuilder-actions-send-alerts.php';

require_once __DIR__ . '/services/class-epicformbuilder-services-settings.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-spam-check-keys.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-logger.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-log-retention.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-log-reader.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-log-problems.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-http.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-log-masker.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-uploads.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-addons.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-captcha.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-availability.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-form-creation.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-starter-form.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-admin-features.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-submission-lock.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-email-layout.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-captcha-alert.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-action-log.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-files.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-form-pages.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-form-changes.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-form-page-rest-controller.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-form-page-content.php';
require_once __DIR__ . '/services/class-epicformbuilder-services-form-page-visibility.php';
require_once __DIR__ . '/handlers/class-epicformbuilder-handlers-file-download.php';
require_once __DIR__ . '/abilities/class-epicformbuilder-abilities.php';

require_once __DIR__ . '/class-epicformbuilder-vite.php';

require_once __DIR__ . '/privacy/class-epicformbuilder-privacy.php';


/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes
 * @author     Epic Solitions Ltd <support@epicformbuilder.com>
 */
class Epicformbuilder {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Epicformbuilder_Loader $loader Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->init_loader();

		$this->define_common_hooks();
		$this->define_admin_hooks();
		$this->define_public_hooks();
		$this->define_preview_hooks();
		$this->define_elementor_hooks();
		$this->define_gutenberg_hooks();
	}

	/**
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function init_loader() {
		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-epicformbuilder-loader.php';

		$this->loader = new Epicformbuilder_Loader();
	}

	/**
	 * Register all the hooks related to the common functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_common_hooks() {
		// Epic Forms routes refuse an owner nobody can tell (since 1.6.0).
		Epicformbuilder_Owner_REST::hooks();

		// Standalone form pages: the post type, its links, the slugs it keeps (since 1.3.0).
		add_action( 'init', [ Epicformbuilder_Services_Form_Pages::class, 'register' ] );
		add_action( 'wp_loaded', [ Epicformbuilder_Services_Form_Pages::class, 'maybe_flush_rewrites' ] );
		add_filter( 'wp_unique_post_slug', [ Epicformbuilder_Services_Form_Pages::class, 'reserve_slugs' ], 10, 6 );
		add_filter( 'wp_unique_post_slug', [ Epicformbuilder_Services_Form_Pages::class, 'keep_trashed_slug' ], 10, 6 );

		add_action( 'epicforms_form_deleted', [ Epicformbuilder_Services_Form_Pages::class, 'form_deleted' ] );

		Epicformbuilder_Services_Form_Page_Visibility::hooks();

		// Abilities for AI agents, where WordPress has the Abilities API (since 1.2.0).
		add_action(
			'plugins_loaded',
			static function () {
				Epicformbuilder_Abilities::init();
			}
		);

		$this->loader->add_action(
			'http_api_debug',
			Epicformbuilder_Services_Logger::get_instance(),
			'log_http_api',
			10,
			5
		);

		$this->loader->add_action(
			'wp_error_added',
			Epicformbuilder_Services_Logger::get_instance(),
			'log_wp_error',
			10,
			4
		);

		// A stored option or transient may be a secret the masker keeps.
		Epicformbuilder_Services_Log_Masker::hooks();

		// Lets add-ons (Pro) write a problem to the log (since 1.7.0).
		$this->loader->add_action(
			'epicforms_log_problem',
			Epicformbuilder_Services_Logger::get_instance(),
			'log_problem',
			10,
			3
		);

		$privacy = new Epicformbuilder_Privacy();

		$this->loader->add_filter( 'wp_privacy_personal_data_exporters', $privacy, 'register_exporters' );
		$this->loader->add_filter( 'wp_privacy_personal_data_erasers', $privacy, 'register_erasers' );
		$this->loader->add_action( 'admin_init', $privacy, 'add_policy_content' );

		if ( is_multisite() ) {
			// Settings and log paths are cached in statics, which would
			// otherwise outlive a switch_to_blog() call and serve one site's
			// data while another is current.
			$this->loader->add_action(
				'switch_blog',
				Epicformbuilder_Services_Settings::get_instance(),
				'reset'
			);

			$this->loader->add_action(
				'switch_blog',
				Epicformbuilder_Services_Logger::get_instance(),
				'reset'
			);

			// Other owners' settings are memoised per request, and their table is per site.
			add_action(
				'switch_blog',
				[ Epicformbuilder_Owner_Settings::class, 'reset' ]
			);

			// The anonymized_utc column check is cached in a static for the
			// same reason. A stale `true` surviving a switch_to_blog() on a
			// partially-migrated multisite would make find_by_email() apply
			// an `anonymized_utc IS NULL` predicate against a table that
			// does not have the column on the newly current site, erroring
			// the query and silently emptying an export or erasure -- the
			// exact bug that cache exists to prevent (see
			// Epicformbuilder_Repositories_Submissions::find_by_email()).
			// The check is a bare static with no owning instance to hand
			// the loader above, so it is registered directly instead.
			add_action(
				'switch_blog',
				[ Epicformbuilder_Repositories_Submissions::class, 'reset_anonymized_column_cache' ]
			);

			// Same for the spam folder columns (since 1.2.0).
			add_action(
				'switch_blog',
				[ Epicformbuilder_Repositories_Submissions::class, 'reset_spam_column_cache' ]
			);

			// And for the entry limit columns (since 1.3.0).
			add_action(
				'switch_blog',
				[ Epicformbuilder_Repositories_Submissions::class, 'reset_limit_column_cache' ]
			);

			// And for the form drafts' accepting switch (since 1.3.0).
			add_action(
				'switch_blog',
				[ Epicformbuilder_Repositories_Form_Drafts::class, 'reset_accepting_column_cache' ]
			);

			// And for the action log table (since 1.2.0).
			add_action(
				'switch_blog',
				[ Epicformbuilder_Repositories_Action_Log::class, 'reset_table_cache' ]
			);
		}

		// A deleted account is detached from its entries; the entries stay (since 1.3.0).
		add_action(
			'deleted_user',
			static function ( $user_id ) {
				( new Epicformbuilder_Repositories_Submissions(
					new Epicformbuilder_Factories_Form(),
					new Epicformbuilder_Factories_Submission()
				) )->clear_user( (int) $user_id );
			}
		);

		// Entries sent before a per-person limit was published count towards it (since 1.3.0).
		add_action( 'epicforms_form_published', [ Epicformbuilder_Services_Availability::class, 'form_published' ] );
		add_action( Epicformbuilder_Services_Availability::BACKFILL_HOOK, [ Epicformbuilder_Services_Availability::class, 'backfill_person_email' ], 10, 3 );

		// The per-submission action log (since 1.2.0): add-ons report their
		// actions' results, and suspected spam gets "not sent" rows.
		add_action( 'epicforms_action_result', [ Epicformbuilder_Services_Action_Log::class, 'report' ], 10, 4 );
		add_action( 'epicforms_submission_marked_spam', [ Epicformbuilder_Services_Action_Log::class, 'record_spam' ], 10, 3 );

		// The File field (since 1.2.0): uploads that never reach a submission
		// are deleted, a spam entry's files go before the entry does, and
		// administrators download files through admin-post.php (logged-out
		// visitors are sent to the login screen first).
		add_action( 'epicforms_pending_values_released', [ Epicformbuilder_Services_Files::class, 'released' ], 10, 1 );
		add_filter( 'epicforms_submission_files_kept', [ Epicformbuilder_Services_Files::class, 'files_kept' ], 5, 3 );
		add_action( 'admin_post_' . Epicformbuilder_Services_Files::DOWNLOAD_ACTION, [ Epicformbuilder_Handlers_File_Download::class, 'callback' ] );
		add_action( 'admin_post_nopriv_' . Epicformbuilder_Services_Files::DOWNLOAD_ACTION, [ Epicformbuilder_Handlers_File_Download::class, 'login' ] );
	}

	/**
	 * Register all the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {
		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-epicformbuilder-admin.php';

		$plugin_admin = new Epicformbuilder_Admin();

		$this->loader->add_action( 'init', $plugin_admin, 'register_scripts_and_styles' );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );

		$this->loader->add_action( 'admin_menu', $plugin_admin, 'menu' );

		$this->loader->add_action( 'admin_post_epicforms_protected_download', $plugin_admin, 'protected_download' );

		// The captcha problem alert (since 1.2.0).
		add_action( 'admin_notices', [ Epicformbuilder_Services_Captcha_Alert::class, 'render' ] );

		// The failed emails notice (since 1.2.0).
		add_action( 'admin_notices', [ Epicformbuilder_Services_Action_Alert::class, 'render' ] );

		/* Initialise config endpoint to fetch Admin application configuration */
		$rest_api_admin_config = new Epicformbuilder_REST_Admin_Config_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_admin_config, 'register_routes' );

		$rest_api_statistics = new Epicformbuilder_REST_Admin_Statistics_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_statistics, 'register_routes' );

		$rest_api_submissions = new Epicformbuilder_REST_Admin_Submissions_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_submissions, 'register_routes' );

		$rest_api_forms = new Epicformbuilder_REST_Admin_Forms_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_forms, 'register_routes' );

		$rest_api_form_page = new Epicformbuilder_REST_Admin_Form_Page_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_form_page, 'register_routes' );

		$rest_api_form_accepting = new Epicformbuilder_REST_Admin_Form_Accepting_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_form_accepting, 'register_routes' );

		$rest_api_form = new Epicformbuilder_REST_Admin_Forms_Statistics_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_form, 'register_routes' );

		$rest_api_form_export = new Epicformbuilder_REST_Admin_Form_Export_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_form_export, 'register_routes' );

		$rest_api_form_draft = new Epicformbuilder_REST_Admin_Form_Draft_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_form_draft, 'register_routes' );

		$rest_api_settings = new Epicformbuilder_REST_Admin_Settings_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_settings, 'register_routes' );

		$rest_api_logs = new Epicformbuilder_REST_Admin_Logs_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_logs, 'register_routes' );

		// The form editor's AI Assistant (since 1.2.0).
		$rest_api_ai = new Epicformbuilder_REST_Admin_AI_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_ai, 'register_routes' );
	}

	/**
	 * Register all the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {
		/**
		 * The class responsible for defining all actions that occur in the public-facing
		 * side of the site.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'public/class-epicformbuilder-public.php';

		$plugin_public = new Epicformbuilder_Public();

		$this->loader->add_action( 'init', $plugin_public, 'register_scripts_and_styles' );

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );

		$this->loader->add_shortcode( 'epicforms', $plugin_public, 'epicforms_shortcode' );

		// Rest API hooks. Initialise config endpoint to fetch Public application configuration.
		$rest_api_public_config = new Epicformbuilder_REST_Public_Config_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_public_config, 'register_routes' );

		$rest_api_form = new Epicformbuilder_REST_Public_Form_Controller();
		$this->loader->add_action( 'rest_api_init', $rest_api_form, 'register_routes' );

		// Form submission hooks.
		$form_statistics_update = new Epicformbuilder_Actions_Update_Form_Statistics_On_Submission();
		$this->loader->add_action( 'epicforms_submission_after_create', $form_statistics_update, 'do', 10, 2 );

		$send_owner_notification_email = new Epicformbuilder_Actions_Send_Owner_Notification_Email();
		$this->loader->add_action( 'epicforms_submission_after_create', $send_owner_notification_email, 'do', 10, 2 );

		$send_confirmation_email = new Epicformbuilder_Actions_Send_Confirmation_Email();
		$this->loader->add_action( 'epicforms_submission_after_create', $send_confirmation_email, 'do', 10, 2 );

		// Telegram, Slack and Discord alerts, after the emails (since 1.2.0).
		$send_alerts = new Epicformbuilder_Actions_Send_Alerts();
		$this->loader->add_action( 'epicforms_submission_after_create', $send_alerts, 'do', 10, 2 );

		$submission_view = new Epicformbuilder_Actions_Mark_Submission_As_Viewed();
		$this->loader->add_action( 'epicforms_submission_view', $submission_view, 'do' );
	}

	/**
	 * Register all the hooks related to the form preview functionality
	 * of the plugin.
	 *
	 * @since 1.0.0
	 */
	private function define_preview_hooks() {
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-epicformbuilder-wordpress-preview.php';

		new Epicformbuilder_WordPress_Preview();
	}

	/**
	 * Register all the hooks related to the Elementor integration
	 * of the plugin.
	 *
	 * @since 1.0.0
	 */
	private function define_elementor_hooks() {
		add_action(
			'elementor/widgets/register',
			function ( $widgets_manager ) {
				require_once plugin_dir_path( __DIR__ ) . 'includes/integrations/class-epicformbuilder-integrations-elementor.php';
				$widgets_manager->register( new Epicformbuilder_Integrations_Elementor( [], null ) );
			}
		);
	}

	/**
	 * Register all the hooks related to the Gutenberg integration
	 * of the plugin.
	 *
	 * @since 1.0.0
	 */
	private function define_gutenberg_hooks() {
		add_action(
			'init',
			function () {
				require_once plugin_dir_path( __DIR__ ) . 'includes/integrations/class-epicformbuilder-integrations-gutenberg.php';
				new Epicformbuilder_Integrations_Gutenberg();
			}
		);
	}


	/**
	 * Run the loader to execute all the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}
}
