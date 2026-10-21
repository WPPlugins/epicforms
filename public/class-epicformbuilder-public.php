<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://epicformbuilder.com
 * @since      1.0.0
 *
 * @package    EpicForms
 * @subpackage EpicForms/public
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @package    EpicForms
 * @subpackage EpicForms/public
 * @author     Epic Solitions Ltd <support@epicformbuilder.com>
 */
class Epicformbuilder_Public {
	/**
	 * Register the JavaScript and CSS for the admin area.
	 *
	 * @since 1.0.0
	 */
	public function register_scripts_and_styles() {
		Epicformbuilder_Vite::register(
			'epicforms-public-client',
			'epicforms-public-css',
			'dist/public.js',
			'dist/public.css',
			[ 'wp-api', 'wp-element' ]
		);
	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {
		global $post;

		// Check if we're in the main query and not admin.
		if ( is_admin() || ! is_singular() ) {
			return;
		}

		// Check if the post object is set and has content with Epic Forms Builder Shortcode in it.
		if ( ! isset( $post->post_content )
			|| ( ! has_shortcode( $post->post_content, 'epicforms' )
				&& ! has_block( 'epicforms/form', $post ) ) ) {
			return;
		}

		wp_enqueue_style( 'epicforms-public-css' );
	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {
		global $post;

		// Check if we're in the main query and not admin
		if ( is_admin() || ! is_singular() ) {
			return;
		}

		// Check if the post object is set and has content with Epic Forms Shortcode in it.
		if ( ! isset( $post->post_content )
			|| ( ! has_shortcode( $post->post_content, 'epicforms' )
				&& ! has_block( 'epicforms/form', $post ) ) ) {
			return;
		}

		Epicformbuilder_Vite::enqueue( 'epicforms-public-client', 'epicforms-public-css', 'src/public/index.jsx' );
	}

	/**
	 * Shortcode to render form.
	 *
	 * @param array|string $attrs   Shortcode attributes; WordPress passes '' when there are none.
	 * @param string|null  $content Enclosed content; unused.
	 * @param string       $tag     Shortcode tag.
	 *
	 * @return string
	 */
	public function epicforms_shortcode( $attrs = [], ?string $content = null, string $tag = '' ): string {
		$attrs = shortcode_atts( [ 'id' => '' ], $attrs, $tag );

		// Same character set as the public form route, which is all a form UID can be.
		$id = (string) preg_replace( '/[^\w-]/', '', (string) $attrs['id'] );

		/**
		 * Fires before rendering the Epic Forms Builder shortcode.
		 *
		 * @since 1.0.0
		 *
		 * @param string $id The form ID.
		 */
		do_action( 'epicforms_before_shortcode', $id );

		// Not require_once: a page can hold more than one form.
		ob_start();
		require __DIR__ . '/partials/epicformbuilder-public-epicformbuilder-shortcode.php';

		return (string) ob_get_clean();
	}
}
