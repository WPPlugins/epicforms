<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://epicformbuilder.com
 * @since      1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/admin
 * @author     Epic Solitions Ltd <support@epicformbuilder.com>
 */
class Epicformbuilder_Admin {
	/**
	 * The ID of this plugin.
	 *
	 * @var string $page_hook_suffix The ID of this plugin.
	 */
	public $page_hook_suffix;

	/**
	 * Register the JavaScript and CSS for the admin area.
	 *
	 * @since 1.0.0
	 */
	public function register_scripts_and_styles() {
		Epicformbuilder_Vite::register(
			'epicforms-admin-client',
			'epicforms-admin-css',
			'dist/admin.js',
			'dist/admin.css',
			[ 'wp-api', 'wp-element' ]
		);
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook_suffix The current admin page.
	 */
	public function enqueue_styles( $hook_suffix ) {
		if ( $hook_suffix !== $this->page_hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'epicforms-admin-css' );
		wp_add_inline_style(
			'epicforms-admin-css',
			'#wpcontent { padding-left: 0; }'
		);
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 *
	 * @param string $hook_suffix The current admin page.
	 */
	public function enqueue_scripts( $hook_suffix ) {
		if ( $hook_suffix !== $this->page_hook_suffix ) {
			return;
		}

		self::enqueue_app();
	}

	/**
	 * Loads the dashboard app (scripts, styles and, after them, whatever
	 * add-ons attach on `epicforms_admin_app_enqueued`). wp-admin's Epic Forms
	 * page calls it; an add-on calls it to run the dashboard on a page of its
	 * own. That page must call wp_head() and wp_footer() and contain
	 * `<div id="epicforms"></div>`. Runs once per request.
	 *
	 * @since 1.5.0
	 */
	public static function enqueue_app(): void {
		if ( did_action( 'epicforms_admin_app_enqueued' ) ) {
			return;
		}

		Epicformbuilder_Vite::enqueue( 'epicforms-admin-client', 'epicforms-admin-css', 'src/admin/index.jsx' );

		/**
		 * Fires once the dashboard app is enqueued, in wp-admin or on an
		 * add-on's own page: attach the data or scripts the app needs here.
		 *
		 * @since 1.5.0
		 */
		do_action( 'epicforms_admin_app_enqueued' );
	}

	/**
	 * The menu icon (assets/menu-icon.svg) as a data URI. WordPress draws a
	 * data URI icon as a background and paints it in the admin colour scheme's
	 * icon colours, like its own icons; an image URL would be drawn as a dimmed
	 * <img>, lower than the others.
	 */
	const MENU_ICON = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgdmlld0JveD0iMC4zMzMgMC4zMzMgMjAgMjAiPjxkZWZzPjxjbGlwUGF0aCBpZD0iYyI+PHBhdGggZD0iTTcuMjQzIDMuMDI5aDYuMTgxYzEuNDY1IDAgMS45OTcuMTUzIDIuNTMyLjQzOS41MzYuMjg3Ljk1Ni43MDcgMS4yNDMgMS4yNDMuMjg2LjUzNS40MzkgMS4wNjcuNDM5IDIuNTMydjYuMTgxYzAgMS40NjUtLjE1MyAxLjk5Ny0uNDM5IDIuNTMyYTIuOTggMi45OCAwIDAgMS0xLjI0MyAxLjI0M2MtLjUzNS4yODYtMS4wNjcuNDM5LTIuNTMyLjQzOUg3LjI0M2MtMS40NjUgMC0xLjk5Ny0uMTUzLTIuNTMyLS40MzlhMi45OCAyLjk4IDAgMCAxLTEuMjQzLTEuMjQzYy0uMjg2LS41MzUtLjQzOS0xLjA2Ny0uNDM5LTIuNTMyVjcuMjQzYzAtMS40NjUuMTUzLTEuOTk3LjQzOS0yLjUzMi4yODctLjUzNi43MDctLjk1NiAxLjI0My0xLjI0My41MzUtLjI4NiAxLjA2Ny0uNDM5IDIuNTMyLS40MzlaIi8+PC9jbGlwUGF0aD48L2RlZnM+PHBhdGggY2xpcC1wYXRoPSJ1cmwoI2MpIiB0cmFuc2Zvcm09InJvdGF0ZSgtNDUgMTAuMzMzIDEwLjMzMykiIGZpbGw9IiNmZmYiIGQ9Ik00LjUzNiAzLjA4N2gxMS41OTRjLjggMCAxLjQ1LjY0OSAxLjQ1IDEuNDQ5djEuMzUzYzAgLjA1My0uMDQ0LjA5Ny0uMDk3LjA5N0g2LjA4MmEuMDk3LjA5NyAwIDAgMC0uMDk2LjA5NnYxMS40MDFjMCAuMDUzLS4wNDQuMDk3LS4wOTcuMDk3SDQuNTM2Yy0uOCAwLTEuNDQ5LS42NDktMS40NDktMS40NVY0LjUzNmMwLS44LjY0OS0xLjQ0OSAxLjQ0OS0xLjQ0OVptNC4zNDggOC41OTlWOC45ODFjMC0uMDUzLjA0My0uMDk3LjA5Ny0uMDk3aDguNTAyYy4wNTMgMCAuMDk3LjA0NC4wOTcuMDk3djIuNzA1YS4wOTcuMDk3IDAgMCAxLS4wOTcuMDk3SDguOTgxYS4wOTcuMDk3IDAgMCAxLS4wOTctLjA5N1ptMCA1Ljc5N3YtMi43MDVjMC0uMDUzLjA0My0uMDk3LjA5Ny0uMDk3aDguNTAyYy4wNTMgMCAuMDk3LjA0NC4wOTcuMDk3djEuMzUzYzAgLjgtLjY0OSAxLjQ1LTEuNDUgMS40NUg4Ljk4MWEuMDk3LjA5NyAwIDAgMS0uMDk3LS4wOThaIi8+PC9zdmc+';

	/**
	 * Where the menu sits: just above Appearance, where form plugins such as
	 * WPForms (58.9) go.
	 */
	const MENU_POSITION = '58.8';

	/**
	 * Adds Epic Forms Builder WordPress admin menu items
	 * @return void
	 */
	public function menu() {
		$this->page_hook_suffix = add_menu_page(
			'Epic Forms',
			'Epic Forms',
			'manage_options',
			'epicforms',
			[ $this, 'render' ],
			self::MENU_ICON,
			self::MENU_POSITION
		);
	}

	/**
	 * Handles protected file download requests
	 *
	 * @return void
	 */
	public function protected_download() {
		check_admin_referer( 'epicforms_protected_download' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized', 'Error', [ 'response' => 403 ] );
		}

		$file = sanitize_file_name( wp_unslash( $_GET['file'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified by check_admin_referer() above.
		$type = sanitize_file_name( wp_unslash( $_GET['type'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified by check_admin_referer() above.

		if ( ! in_array( $type, [ 'exports', 'logs' ], true ) ) {
			wp_die( 'File not found', 'Error', [ 'response' => 404 ] );
		}

		$filepath = Epicformbuilder_Services_Uploads::base_dir() . "{$type}/{$file}";

		if ( ! $file || ! file_exists( $filepath ) ) {
			wp_die( 'File not found', 'Error', [ 'response' => 404 ] );
		}

		nocache_headers();
		header( 'Content-Description: File Transfer' );
		$content_type = 'exports' === $type ? 'text/csv; charset=utf-8' : 'text/plain; charset=utf-8';
		header( 'Content-Type: ' . $content_type );
		header( 'Content-Disposition: attachment; filename="' . basename( $filepath ) . '"' );
		header( 'Content-Length: ' . filesize( $filepath ) );
		flush();
		readfile( $filepath ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streaming file download to browser
		exit;
	}

	/**
	 * Renders Epic Forms Builder admin index page with ReactJS app on it
	 * @return void
	 */
	public function render() {
		include_once __DIR__ . '/partials/epicformbuilder-admin-display.php';
	}
}
