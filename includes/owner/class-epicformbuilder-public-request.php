<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The form a public request names, for owner providers: a provider that
 * scopes visitors' requests by the form's owner asks here which form the
 * request is for.
 *
 * It works from `plugins_loaded` priority 0 onward. It reads the URL the way
 * WordPress routes a REST request (WP::parse_request() and
 * rest_api_loaded()): a posted or queried `rest_route` first, else the path
 * after the home path and the REST prefix (`rest_url_prefix`). It doesn't
 * need rewrite rules or the REST server, and it remembers nothing, so it
 * can be called again after the request changes (in tests).
 *
 * @since 1.6.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/owner
 */
final class Epicformbuilder_Public_Request {

	/**
	 * The REST namespace of core's public routes.
	 *
	 * Its dots stay unescaped in the patterns below: the REST server matches
	 * routes as regexes built from this very string, so a request for
	 * `/epicforms/v1x0x0/public/…` reaches the same handler.
	 */
	private const NAMESPACE = '/epicforms/v1.0.0/public';

	/**
	 * Gives the uid of the form the current request names.
	 *
	 * @since 1.6.0
	 *
	 * @return string|null The uid (letters, digits, `_` and `-`), or null when
	 *                     the request names no form or isn't a public form
	 *                     request.
	 */
	public static function form_uid(): ?string {
		// wp-admin never serves REST routes (rest_api_loaded()).
		if ( defined( 'WP_ADMIN' ) && WP_ADMIN ) {
			return null;
		}

		$route = self::route();

		if ( null === $route ) {
			return null;
		}

		if ( 1 === preg_match( '#^' . self::NAMESPACE . '/config$#i', $route ) ) {
			// Read-only: names a form, and uid() accepts only letters, digits, _ and -.
			return self::uid( isset( $_GET['form'] ) ? wp_unslash( $_GET['form'] ) : null ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		/**
		 * Filters the public routes that name a form.
		 *
		 * Each entry is a regex matched against the REST route, relative to
		 * the REST root and with its leading slash (for example
		 * `/epicforms-pro/v1/payment/abc/intent`), with a named group `form`
		 * that captures the form uid. Add your patterns when your main
		 * plugin file loads: owner providers may ask from `plugins_loaded`
		 * priority 0. The first pattern that matches wins.
		 *
		 * @since 1.6.0
		 *
		 * @param string[] $patterns Regexes with a named group `form`.
		 */
		$patterns = apply_filters(
			'epicforms_public_form_routes',
			[
				// Load, submission, file upload and remove, captcha verify.
				'#^' . self::NAMESPACE . '/form/(?P<form>[\w-]+)(?:/|$)#i',
			]
		);

		foreach ( is_array( $patterns ) ? $patterns : [] as $pattern ) {
			if ( is_string( $pattern ) && 1 === preg_match( $pattern, $route, $matches ) && isset( $matches['form'] ) ) {
				return self::uid( $matches['form'] );
			}
		}

		return null;
	}

	/**
	 * The REST route of the current request, as WordPress will see it.
	 *
	 * @return string|null Null when the request isn't for the REST API.
	 */
	private static function route(): ?string {
		// phpcs:disable WordPress.Security.NonceVerification -- read-only: which route a request is for; nothing is stored or output.
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared against anchored patterns only.
		// WP::parse_request(): a posted, then a queried, rest_route beats the path.
		foreach ( [ $_POST, $_GET ] as $source ) {
			if ( isset( $source['rest_route'] ) ) {
				$value = wp_unslash( $source['rest_route'] );

				return is_string( $value ) && '' !== $value ? untrailingslashit( $value ) : null;
			}
		}

		if ( ! isset( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
			return null;
		}

		$uri = wp_unslash( $_SERVER['REQUEST_URI'] );
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		// phpcs:enable WordPress.Security.NonceVerification

		$path = trim( explode( '?', $uri, 2 )[0], '/' );
		$home = wp_parse_url( home_url(), PHP_URL_PATH );

		if ( is_string( $home ) && '' !== trim( $home, '/' ) ) {
			$path = trim( (string) preg_replace( '|^' . preg_quote( trim( $home, '/' ), '|' ) . '|i', '', $path ), '/' );
		}

		// Index permalinks (/index.php/wp-json/…) reach the same rules.
		if ( 0 === strpos( $path, 'index.php/' ) ) {
			$path = substr( $path, strlen( 'index.php/' ) );
		}

		$prefix = trim( rest_get_url_prefix(), '/' ) . '/';

		if ( '/' === $prefix || 0 !== strpos( $path, $prefix ) ) {
			return null;
		}

		return untrailingslashit( '/' . substr( $path, strlen( $prefix ) ) );
	}

	/**
	 * A form uid, or null when the value isn't one.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string|null
	 */
	private static function uid( $value ): ?string {
		// ASCII only and no trailing newline, whatever the locale.
		return is_string( $value ) && 1 === preg_match( '/^[A-Za-z0-9_-]+$/D', $value ) ? $value : null;
	}
}
