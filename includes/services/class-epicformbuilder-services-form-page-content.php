<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a new standalone form page starts with.
 *
 * With Elementor active the page is an Elementor page holding the Epic Forms
 * widget (its `post_content` is the shortcode, so the form still shows if
 * Elementor is later deactivated); otherwise it is a block page holding the
 * Epic Forms block. After creation the content belongs to the site owner.
 *
 * @since 1.3.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Form_Page_Content {

	/**
	 * Whether new form pages start as Elementor pages.
	 *
	 * @return bool
	 */
	public static function elementor_available(): bool {
		/**
		 * Filters whether a new form page starts as an Elementor page.
		 *
		 * @since 1.3.0
		 *
		 * @param bool $uses_elementor Whether Elementor has loaded.
		 */
		return (bool) apply_filters( 'epicforms_form_page_uses_elementor', did_action( 'elementor/loaded' ) > 0 );
	}

	/**
	 * The Epic Forms block, as stored in a block page.
	 *
	 * @param string $uid The form's uid.
	 * @return string
	 */
	public static function block_markup( string $uid ): string {
		return '<!-- wp:epicforms/form ' . wp_json_encode( [ 'id' => $uid ] ) . ' /-->';
	}

	/**
	 * The Epic Forms shortcode.
	 *
	 * @param string $uid The form's uid.
	 * @return string
	 */
	public static function shortcode( string $uid ): string {
		return '[epicforms id="' . $uid . '"]';
	}

	/**
	 * The Elementor layout holding the Epic Forms widget: one container on a
	 * site using containers, otherwise a full-width section and column.
	 *
	 * @param string $uid The form's uid.
	 * @return array
	 */
	public static function elementor_data( string $uid ): array {
		$widget = [
			'id'         => self::element_id(),
			'elType'     => 'widget',
			'settings'   => [ 'form_id' => $uid ],
			'elements'   => [],
			'widgetType' => 'epicforms',
		];

		if ( self::uses_containers() ) {
			return [
				[
					'id'       => self::element_id(),
					'elType'   => 'container',
					'settings' => [],
					'elements' => [ $widget ],
					'isInner'  => false,
				],
			];
		}

		return [
			[
				'id'       => self::element_id(),
				'elType'   => 'section',
				'settings' => [],
				'elements' => [
					[
						'id'       => self::element_id(),
						'elType'   => 'column',
						'settings' => [ '_column_size' => 100 ],
						'elements' => [ $widget ],
						'isInner'  => false,
					],
				],
				'isInner'  => false,
			],
		];
	}

	/**
	 * Marks a page as an Elementor page holding the Epic Forms widget.
	 *
	 * @param int    $post_id The page's ID.
	 * @param string $uid     The form's uid.
	 * @return void
	 */
	public static function seed_elementor( int $post_id, string $uid ): void {
		update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $post_id, '_elementor_template_type', 'wp-page' );

		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			update_post_meta( $post_id, '_elementor_version', ELEMENTOR_VERSION );
		}

		update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( self::elementor_data( $uid ) ) ) );
	}

	/**
	 * Whether a page is opened in Elementor.
	 *
	 * @param int $post_id The page's ID.
	 * @return bool
	 */
	public static function is_elementor_page( int $post_id ): bool {
		return 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true ) && self::elementor_available();
	}

	/**
	 * Whether Elementor builds new layouts from containers on this site.
	 *
	 * @return bool
	 */
	private static function uses_containers(): bool {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}

		$plugin = \Elementor\Plugin::$instance;

		if ( ! is_object( $plugin ) || ! isset( $plugin->experiments ) || ! is_object( $plugin->experiments ) ) {
			return false;
		}

		return (bool) $plugin->experiments->is_feature_active( 'container' );
	}

	/**
	 * An Elementor element id: seven lowercase hex characters.
	 *
	 * @return string
	 */
	private static function element_id(): string {
		return substr( bin2hex( random_bytes( 4 ) ), 0, 7 );
	}
}
