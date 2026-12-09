<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which dashboard sections are on. All are on by default; an add-on that
 * runs the dashboard somewhere else switches some off with
 * `epicforms_admin_features`. A section that is off is hidden in the
 * dashboard and refused by its REST routes.
 *
 * @since 1.5.0
 */
class Epicformbuilder_Services_Admin_Features {

	public const FEATURE_OFF = 'epicforms_feature_off';

	private const DEFAULTS = [
		'formPages'     => true,
		'aiAssistant'   => true,
		'madeBySetting' => true,
	];

	/**
	 * Every feature flag.
	 *
	 * @return array<string,bool>
	 */
	public static function all(): array {
		$defaults = self::DEFAULTS;

		// Form pages are WordPress posts, which have no owner: they exist
		// for the site's own forms only (owner ''), so for any other owner,
		// or one nobody can tell, they start off (since 1.6.0).
		if ( ! self::site_owner() ) {
			$defaults['formPages'] = false;
		}

		/**
		 * Filters which dashboard sections are on.
		 *
		 * Core keys: formPages (a form's standalone page), aiAssistant (the
		 * editor's AI Assistant), madeBySetting (Settings → Branding's
		 * "made by" toggle). Add-ons read and add their own keys (letters and
		 * digits, starting with a letter); values are read as booleans, and a
		 * key nobody set is on.
		 *
		 * @since 1.5.0
		 * @since 1.6.0 formPages starts off when the owner isn't the site's own ('').
		 *
		 * @param array<string,bool> $features Key => on.
		 */
		$given = apply_filters( 'epicforms_admin_features', $defaults );

		$features = $defaults;
		foreach ( is_array( $given ) ? $given : [] as $key => $on ) {
			if ( is_string( $key ) && preg_match( '/^[a-zA-Z][a-zA-Z0-9]*$/', $key ) ) {
				$features[ $key ] = (bool) $on;
			}
		}

		return $features;
	}

	/**
	 * Whether a feature is on; one nobody named is.
	 *
	 * @param string $key Feature key.
	 *
	 * @return bool
	 */
	public static function enabled( string $key ): bool {
		return self::all()[ $key ] ?? true;
	}

	/**
	 * Whether the current owner is the site's own (''). False for any other
	 * owner and for one nobody can tell.
	 *
	 * @since 1.6.0
	 *
	 * @return bool
	 */
	public static function site_owner(): bool {
		try {
			return '' === Epicformbuilder_Owner::current();
		} catch ( Epicformbuilder_Owner_Unknown $e ) {
			return false;
		}
	}

	/**
	 * The error a route of a switched-off section answers with.
	 *
	 * @return WP_Error
	 */
	public static function refusal(): WP_Error {
		return new WP_Error(
			self::FEATURE_OFF,
			__( 'This part of Epic Forms is switched off on this site.', 'epicforms' ),
			[ 'status' => 403 ]
		);
	}
}
