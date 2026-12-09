<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps Epic Forms REST routes from answering for an owner nobody can tell.
 *
 * Routes in the `epicforms/…` and `epicforms-pro/…` namespaces (and no
 * other: `epicforms-wix/…` or `epicformsx/…` are someone else's) are
 * owner-scoped. When the owner is unknown they answer
 * `WP_Error( 'epicforms_owner_unknown' )` with status 403, before their
 * permission callback runs. An endpoint opts out with the option
 * `'epicforms_owner'`:
 *
 * - `'required'` (the default, and what any other value means): refused
 *   when the owner is unknown;
 * - `'optional'`: runs, and its callback handles an unknown owner itself;
 * - `'none'`: install-wide, runs whatever the owner.
 *
 * Put the option in the endpoint array, next to `callback`, or once at the
 * top of the route's arguments for all its endpoints. An
 * `Epicformbuilder_Owner_Unknown` thrown inside the callback or the
 * permission callback of any of these endpoints, whatever the option,
 * becomes the same 403. Permission callbacks run more than once: WordPress
 * also calls every endpoint's own to build the `Allow` header of the answer
 * (rest_send_allow_header() on `rest_post_dispatch`), the 403 included.
 *
 * @since 1.6.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/owner
 */
final class Epicformbuilder_Owner_REST {

	/**
	 * The endpoint option.
	 *
	 * @since 1.6.0
	 */
	public const OPTION = 'epicforms_owner';

	/**
	 * Refused when the owner is unknown (the default).
	 *
	 * @since 1.6.0
	 */
	public const REQUIRED = 'required';

	/**
	 * Runs when the owner is unknown; the callback copes.
	 *
	 * @since 1.6.0
	 */
	public const OPTIONAL = 'optional';

	/**
	 * Install-wide: the owner doesn't matter.
	 *
	 * @since 1.6.0
	 */
	public const NONE = 'none';

	/**
	 * The error code of a refusal.
	 *
	 * @since 1.6.0
	 */
	public const ERROR = 'epicforms_owner_unknown';

	/**
	 * Adds the guard to the REST server.
	 *
	 * @since 1.6.0
	 *
	 * @return void
	 */
	public static function hooks(): void {
		add_filter( 'rest_endpoints', [ self::class, 'endpoints' ] );
		// Last, so no later filter turns the refusal back into a pass.
		add_filter( 'rest_request_before_callbacks', [ self::class, 'before_callbacks' ], PHP_INT_MAX, 3 );
		// Last, so another plugin's own short-circuit still wins.
		add_filter( 'rest_dispatch_request', [ self::class, 'dispatch' ], PHP_INT_MAX, 4 );
	}

	/**
	 * The refusal: the owner of this request is unknown.
	 *
	 * @since 1.6.0
	 *
	 * @return WP_Error
	 */
	public static function error(): WP_Error {
		return new WP_Error(
			self::ERROR,
			__( 'Epic Forms can’t tell whose forms this request is for, so it can’t answer it.', 'epicforms' ),
			[ 'status' => 403 ]
		);
	}

	/**
	 * Whether a request route is in an Epic Forms namespace.
	 *
	 * Case-insensitive, as the REST server matches routes.
	 *
	 * @since 1.6.0
	 *
	 * @param string $route The request route, e.g. `/epicforms/v1.0.0/admin/forms`.
	 *
	 * @return bool
	 */
	public static function is_epicforms_route( string $route ): bool {
		return 1 === preg_match( '#^/epicforms(?:-pro)?/#i', $route );
	}

	/**
	 * For the Epic Forms routes (filter `rest_endpoints`): copies a
	 * route-level `epicforms_owner` into each endpoint that doesn't set its
	 * own, since WordPress keeps route-level options away from the handler
	 * the guard reads, and wraps each permission callback so that an unknown
	 * owner met there answers the 403 instead of a fatal error.
	 *
	 * @since 1.6.0
	 *
	 * @param array $endpoints Route => endpoints.
	 *
	 * @return array
	 */
	public static function endpoints( $endpoints ) {
		if ( ! is_array( $endpoints ) ) {
			return $endpoints;
		}

		foreach ( $endpoints as $route => $handlers ) {
			if ( ! is_string( $route ) || ! is_array( $handlers ) || ! self::is_epicforms_route( $route ) ) {
				continue;
			}

			// A single endpoint, not yet in a list.
			if ( isset( $handlers['callback'] ) ) {
				$endpoints[ $route ] = self::guard_permission( $handlers );
				continue;
			}

			foreach ( $handlers as $key => $handler ) {
				if ( ! is_numeric( $key ) || ! is_array( $handler ) ) {
					continue;
				}

				if ( isset( $handlers[ self::OPTION ] ) && ! isset( $handler[ self::OPTION ] ) ) {
					$handler[ self::OPTION ] = $handlers[ self::OPTION ];
				}

				$endpoints[ $route ][ $key ] = self::guard_permission( $handler );
			}
		}

		return $endpoints;
	}

	/**
	 * Wraps an endpoint's permission callback: an unknown owner met there
	 * answers the 403. `__return_true` can't meet one and stays as it is.
	 *
	 * @param array $handler The endpoint.
	 *
	 * @return array
	 */
	private static function guard_permission( array $handler ): array {
		$permission = $handler['permission_callback'] ?? null;

		if ( null === $permission || '__return_true' === $permission || ! is_callable( $permission ) ) {
			return $handler;
		}

		$handler['permission_callback'] = static function ( $request ) use ( $permission ) {
			try {
				return call_user_func( $permission, $request );
			} catch ( Epicformbuilder_Owner_Unknown $e ) {
				return self::error();
			}
		};

		return $handler;
	}

	/**
	 * Refuses an owner-scoped Epic Forms request whose owner is unknown,
	 * before its permission callback (filter `rest_request_before_callbacks`).
	 *
	 * @since 1.6.0
	 *
	 * @param mixed           $response What the request answers so far (null, or an error).
	 * @param array           $handler  The matched endpoint.
	 * @param WP_REST_Request $request  The request.
	 *
	 * @return mixed
	 */
	public static function before_callbacks( $response, $handler, $request ) {
		if ( is_wp_error( $response ) || ! $request instanceof WP_REST_Request || ! self::is_epicforms_route( $request->get_route() ) ) {
			return $response;
		}

		$mode = is_array( $handler ) ? ( $handler[ self::OPTION ] ?? self::REQUIRED ) : self::REQUIRED;

		if ( self::OPTIONAL !== $mode && self::NONE !== $mode && ! Epicformbuilder_Owner::known() ) {
			return self::error();
		}

		return $response;
	}

	/**
	 * Runs an Epic Forms callback so that an unknown owner met inside it
	 * becomes the 403 (filter `rest_dispatch_request`). Any other route is
	 * left to WordPress.
	 *
	 * @since 1.6.0
	 *
	 * @param mixed           $result  A result another filter already gave, or null.
	 * @param WP_REST_Request $request The request.
	 * @param string          $route   The matched route.
	 * @param array           $handler The matched endpoint.
	 *
	 * @return mixed
	 */
	public static function dispatch( $result, $request, $route, $handler ) {
		if ( null !== $result || ! $request instanceof WP_REST_Request || ! self::is_epicforms_route( $request->get_route() ) || ! is_array( $handler ) || ! isset( $handler['callback'] ) || ! is_callable( $handler['callback'] ) ) {
			return $result;
		}

		try {
			$response = call_user_func( $handler['callback'], $request );
		} catch ( Epicformbuilder_Owner_Unknown $e ) {
			return self::error();
		}

		// Null would make WordPress call the callback a second time.
		return null === $response ? rest_ensure_response( null ) : $response;
	}
}
