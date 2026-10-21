<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The WordPress preview functionality for Epicforms.
 *
 * @link       https://epicformbuilder.com
 * @since      1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/admin
 */
class Epicformbuilder_Wordpress_Preview {

	/**
	 * Constructor to set up hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'init', [ $this, 'init' ] );
		add_filter( 'query_vars', [ $this, 'query_vars' ] );
		add_action( 'template_redirect', [ $this, 'preview' ] );
	}

	/**
	 * Initialize rewrite rules.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init() {
		add_rewrite_rule( '^epicforms/preview/?', 'index.php?epicforms_preview=1', 'top' );
	}

	/**
	 * Add custom query vars.
	 *
	 * @since 1.0.0
	 *
	 * @param array $query_vars Existing query vars.
	 * @return array Modified query vars.
	 */
	public function query_vars( $query_vars ) {
		$query_vars[] = 'epicforms_preview';
		return $query_vars;
	}

	/**
	 * Only administrators with a valid preview nonce may render a preview.
	 *
	 * @since 1.0.0
	 *
	 * @param string $nonce Nonce from the request.
	 * @return bool
	 */
	public static function is_allowed( string $nonce ): bool {
		return current_user_can( 'manage_options' )
			&& false !== wp_verify_nonce( $nonce, 'epicforms_preview' );
	}

	/**
	 * Form uids are [A-Za-z0-9_-]; anything else is rejected outright.
	 *
	 * @since 1.0.0
	 *
	 * @param string $raw Raw id.
	 * @return string The id, or '' when invalid.
	 */
	public static function sanitize_form_id( string $raw ): string {
		return 1 === preg_match( '/^[A-Za-z0-9_-]{1,64}$/', $raw ) ? $raw : '';
	}

	/**
	 * Handle the preview display.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function preview() {
		if ( ! get_query_var( 'epicforms_preview' ) ) {
			return;
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- this *is* the nonce, verified via is_allowed() below.
		if ( ! self::is_allowed( $nonce ) ) {
			wp_die( esc_html__( 'You are not allowed to preview this form.', 'epicforms' ), '', [ 'response' => 403 ] );
		}

		// Nonce verified in is_allowed() above.
		$form_id = self::sanitize_form_id( isset( $_GET['id'] ) ? sanitize_text_field( wp_unslash( $_GET['id'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' === $form_id ) {
			wp_die( esc_html__( 'Invalid form.', 'epicforms' ), '', [ 'response' => 400 ] );
		}

		// The public bundle is an ES module: enqueueing the classic handle alone
		// only pulls in its dependency stubs, leaving the form container empty.
		Epicformbuilder_Vite::enqueue( 'epicforms-public-client', 'epicforms-public-css', 'src/public/index.jsx' );

		status_header( 200 );
		nocache_headers();

		// Use theme header/footer for realism.
		get_header();

		echo '<div class="epicform-preview" style="max-width: 600px; margin: 2rem auto; padding: 1rem; border: 1px solid #ccc; border-radius: 8px;">';
		// Render directly rather than building a shortcode string from input.
		echo ( new Epicformbuilder_Public() )->epicforms_shortcode( [ 'id' => $form_id ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shortcode output is built and escaped by the renderer.
		echo '</div>';

		get_footer();
		exit;
	}
}
