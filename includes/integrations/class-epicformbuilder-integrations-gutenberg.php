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

		$list = self::style_list();

		// A size field can hand over a bare unit ("px") with no number: unset.
		$units = [];
		foreach ( $list['declarations'] as $declaration ) {
			if ( ! empty( $declaration['unit'] ) ) {
				$units[ $declaration['attribute'] ] = true;
			}
		}
		$set = static function ( string $key ) use ( $value, $units ): string {
			$css = $value( $key );
			return isset( $units[ $key ] ) && ! preg_match( '/\d/', $css ) ? '' : $css;
		};

		// Only the styles set in the sidebar are written: an unset one is left
		// to public.css, where the theme-mode block follows the theme.
		$style = '';
		foreach ( $list['declarations'] as $declaration ) {
			$css = $set( $declaration['attribute'] );
			if ( '' === $css ) {
				continue;
			}
			if ( isset( $declaration['preset'] ) ) {
				$css = 'var(--' . $declaration['preset'] . '-' . $css . ')';
			}
			$style .= $declaration['property'] . ': ' . $css . ';';
		}

		// A set style also marks the block, so public.css can let it win over
		// the theme for that one property. wp-block-button: the theme's Button
		// block styles (".wp-block-button .wp-block-button__link") reach the
		// form's buttons, which carry wp-block-button__link inside the block.
		$classes = [ 'epicforms', 'epicforms--theme', 'wp-block-button' ];
		foreach ( $list['classes'] as $marker ) {
			foreach ( $marker['attributes'] as $attribute ) {
				if ( '' !== $set( $attribute ) ) {
					$classes[] = $marker['class'];
					break;
				}
			}
		}

		return sprintf(
			'<div id="%s" class="%s" data-id="%s" style="%s"></div>',
			esc_attr( uniqid( 'epicforms-' ) ),
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( (string) ( $attributes['id'] ?? '' ) ),
			esc_attr( safecss_filter_attr( $style ) )
		);
	}

	/**
	 * The block's style attributes, shared with the editor preview
	 * (src/public/block-style.json).
	 *
	 * @return array{declarations: array<int, array{property: string, attribute: string, preset?: string, unit?: bool}>, classes: array<int, array{class: string, attributes: string[]}>}
	 */
	private static function style_list(): array {
		static $list = null;
		if ( null === $list ) {
			$decoded = wp_json_file_decode( dirname( __DIR__, 2 ) . '/src/public/block-style.json', [ 'associative' => true ] );
			$list    = array_merge(
				[
					'declarations' => [],
					'classes'      => [],
				],
				(array) $decoded
			);
		}
		return $list;
	}
}
