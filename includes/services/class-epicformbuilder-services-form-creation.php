<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a new form may be created: the dashboard's New form and Duplicate,
 * an AI agent's create-form, and the starter form. Core never refuses one itself; an add-on
 * (a plan's form cap, say) says why through `epicforms_form_create_problems`.
 *
 * @since 1.5.0
 */
class Epicformbuilder_Services_Form_Creation {

	/**
	 * Why a new form can't be created; empty when it can.
	 *
	 * @param string $source  'new' (New form), 'duplicate' (Duplicate), 'agent' (create-form ability)
	 *                        or 'starter' (the starter form, since 1.6.0).
	 * @param array  $context 'new': [ 'alias' => template alias ]; 'duplicate': [ 'from' => source form uid ]; 'agent': [];
	 *                        'starter': [ 'alias' => 'contact' ].
	 *
	 * @return string[] Unique, non-empty messages.
	 */
	public static function problems( string $source, array $context ): array {
		/**
		 * Filters why a new form can't be created. Return one message per
		 * reason (shown to the person as is); leave the list empty to allow it.
		 *
		 * @since 1.5.0
		 *
		 * @param string[] $problems Messages; empty by default.
		 * @param string   $source   'new', 'duplicate', 'agent' or (since 1.6.0) 'starter'.
		 * @param array    $context  'new': [ 'alias' => string ]; 'duplicate': [ 'from' => uid ]; 'agent': [];
		 *                           'starter': [ 'alias' => 'contact' ].
		 */
		$problems = apply_filters( 'epicforms_form_create_problems', [], $source, $context );

		$clean = [];
		foreach ( is_array( $problems ) ? $problems : [] as $problem ) {
			if ( is_string( $problem ) && '' !== trim( $problem ) ) {
				$clean[] = trim( $problem );
			}
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * The error a refused create answers with.
	 *
	 * @param string[] $problems From problems().
	 *
	 * @return WP_Error
	 */
	public static function refusal( array $problems ): WP_Error {
		return new WP_Error(
			'epicforms_form_not_creatable',
			/* translators: %s: why the form can't be created, from an add-on. */
			sprintf( __( 'The form wasn’t created: %s', 'epicforms' ), implode( ' ', $problems ) ),
			[
				'status'   => 403,
				'problems' => $problems,
			]
		);
	}
}
