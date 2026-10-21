<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Epicformbuilder Gutenberg Integration Class
 *
 * @package Epicformbuilder
 */
class Epicformbuilder_Integrations_Gutenberg {
	/**
	 * Constructor method for the Epicformbuilder_Integrations_Gutenberg class.
	 *
	 * This constructor registers the necessary scripts and styles for the Gutenberg block.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		wp_register_script(
			'epicforms-gutenberg-block',
			EPICFORMS_URL . 'dist/gutenberg.iife.js',
			[ 'wp-api', 'wp-element', 'jquery' ],
			EPICFORMS_VERSION,
			true
		);

		// The block's `editorStyle` (block.json) references this handle, but it is only
		// registered on the frontend (wp_enqueue_scripts). Register it here too so the
		// form is styled inside the block editor, not just on the front end.
		if ( ! wp_style_is( 'epicforms-public-css', 'registered' ) ) {
			wp_register_style(
				'epicforms-public-css',
				EPICFORMS_URL . 'dist/public.css',
				[],
				EPICFORMS_VERSION
			);
		}

		add_filter( 'block_type_metadata', [ __CLASS__, 'filter_block_metadata' ] );

		register_block_type(
			__DIR__ . '/../../dist',
			[ 'render_callback' => [ __CLASS__, 'render' ] ]
		);
	}

	/**
	 * Lets add-ons extend the block's inserter search keywords.
	 *
	 * @since 1.0.0
	 *
	 * @param array $metadata Block metadata read from block.json.
	 * @return array
	 */
	public static function filter_block_metadata( array $metadata ): array {
		if ( 'epicforms/form' !== ( $metadata['name'] ?? '' ) ) {
			return $metadata;
		}

		/** This filter is documented in docs/hooks.md */
		$keywords             = (array) apply_filters( 'epicforms_search_keywords', (array) ( $metadata['keywords'] ?? [] ) );
		$metadata['keywords'] = array_values( array_unique( array_map( 'strval', $keywords ) ) );

		return $metadata;
	}

	/**
	 * Render the Epicformbuilder block.
	 *
	 * @since 1.0.0
	 *
	 * @param array $attributes Block attributes.
	 */
	public static function render( array $attributes ): string {
		// Block attributes are author input. Strip the characters that would
		// let one value close its declaration and start another.
		$value = static function ( string $key ) use ( $attributes ): string {
			return (string) preg_replace( '/[;{}<>"\'\\\\]/', '', (string) ( $attributes[ $key ] ?? '' ) );
		};

		$declarations = [
			'--font-size'               => 'var(--font-size-' . $value( 'inputSize' ) . ')',
			'--hint-size'               => 'var(--hint-size-' . $value( 'labelSize' ) . ')',
			'--title-size'              => 'var(--title-size-' . $value( 'labelSize' ) . ')',
			'--subtitle-size'           => 'var(--subtitle-size-' . $value( 'labelSize' ) . ')',
			'--input-border-style'      => $value( 'inputBorderStyle' ),
			'--input-border-width'      => $value( 'inputBorderWidth' ),
			'--input-border-radius'     => $value( 'inputBorderRadius' ),
			'--input-background-color'  => $value( 'inputBackgroundColor' ),
			'--input-border-color'      => $value( 'inputBorderColor' ),
			'--input-text-color'        => $value( 'inputTextColor' ),
			'--input-placeholder-color' => $value( 'inputPlaceholderColor' ),
			'--label-size'              => 'var(--label-size-' . $value( 'labelSize' ) . ')',
			'--label-text-color'        => $value( 'labelColor' ),
			'--hint-text-color'         => $value( 'hintColor' ),
			'--error-text-color'        => $value( 'errorColor' ),
			'--button-size'             => 'var(--button-size-' . $value( 'buttonSize' ) . ')',
			'--button-border-style'     => $value( 'buttonBorderStyle' ),
			'--button-border-width'     => $value( 'buttonBorderWidth' ),
			'--button-border-radius'    => $value( 'buttonBorderRadius' ),
			'--button-background-color' => $value( 'buttonBackgroundColor' ),
			'--button-border-color'     => $value( 'buttonBorderColor' ),
			'--button-text-color'       => $value( 'buttonTextColor' ),
			'--block-padding'           => $value( 'blockPadding' ),
			'--block-border-style'      => $value( 'blockBorderStyle' ),
			'--block-border-width'      => $value( 'blockBorderWidth' ),
			'--block-border-radius'     => $value( 'blockBorderRadius' ),
			'--block-shadow'            => 'var(--block-shadow-' . $value( 'blockShadow' ) . ')',
			'--block-background-color'  => $value( 'blockBackgroundColor' ),
			'--block-border-color'      => $value( 'blockBorderColor' ),
		];

		$style = '';
		foreach ( $declarations as $property => $css ) {
			$style .= $property . ': ' . $css . ';';
		}

		return sprintf(
			'<div id="%s" class="epicforms" data-id="%s" style="%s"></div>',
			esc_attr( uniqid( 'epicforms-' ) ),
			esc_attr( (string) ( $attributes['id'] ?? '' ) ),
			esc_attr( safecss_filter_attr( $style ) )
		);
	}
}
