<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Masks secrets in log lines (since 1.7.0).
 *
 * A masked secret keeps its first 4 and last 4 characters, enough to tell two
 * keys apart; a secret shorter than 12 characters becomes `****`. Secrets are
 * found by name (headers and keys in structured data) and by value (the
 * secrets the site holds, wherever they appear in text). Signatures are not
 * masked, and everything else is logged in full.
 *
 * @since 1.7.0
 */
class Epicformbuilder_Services_Log_Masker {

	/**
	 * Header names whose values are secrets, lower case.
	 *
	 * @since 1.7.0
	 */
	public const HEADER_NAMES = [
		'authorization',
		'api-token',
		'api-key',
		'x-kit-api-key',
		'x-api-key',
		'cookie',
		'set-cookie',
	];

	/**
	 * Data keys whose values are secrets, lower case.
	 *
	 * @since 1.7.0
	 */
	public const KEY_NAMES = [
		'secret',
		'client_secret',
		'access_token',
		'refresh_token',
		'password',
		'api_key',
		'apikey',
		'licence_assertion',
		'id_token',
	];

	/**
	 * Secrets shorter than this are not looked for by value in text.
	 *
	 * @since 1.7.0
	 */
	private const MIN_TEXT_SECRET_LENGTH = 6;

	/**
	 * How deep masking follows nested data. Deeper data, such as an array
	 * that holds a reference to itself, becomes TOO_DEEP.
	 *
	 * @since 1.7.0
	 */
	private const MAX_DEPTH = 32;

	/**
	 * What stands in for data nested deeper than MAX_DEPTH.
	 *
	 * @since 1.7.0
	 */
	private const TOO_DEEP = '(nested too deep)';

	/**
	 * What stands in for an object met again inside itself.
	 *
	 * @since 1.7.0
	 */
	private const CIRCULAR = '(circular)';

	/**
	 * How many values one masking call looks at. The rest become TOO_MUCH,
	 * so data that shares objects many times over can't use up memory.
	 *
	 * @since 1.7.0
	 */
	private const MAX_VALUES = 5000;

	/**
	 * What stands in for every value past MAX_VALUES.
	 *
	 * @since 1.7.0
	 */
	private const TOO_MUCH = '(too much data)';

	/**
	 * What the epicforms_log_secrets filter returned this request, by owner.
	 *
	 * @var array<string, array{print: string, callbacks: array, secrets: array}>
	 */
	private static $cache = [];

	/**
	 * First 4 characters, `****`, last 4; `****` when under 12 characters.
	 * Counts UTF-8 characters, not bytes, so a character is never split.
	 *
	 * @since 1.7.0
	 *
	 * @param string $secret The secret.
	 */
	public static function mask_secret( string $secret ): string {
		$chars = self::characters( $secret );

		if ( count( $chars ) < 12 ) {
			return '****';
		}

		return implode( '', array_slice( $chars, 0, 4 ) ) . '****' . implode( '', array_slice( $chars, -4 ) );
	}

	/**
	 * Splits a string into UTF-8 characters; a string that isn't valid
	 * UTF-8 is split into bytes.
	 *
	 * @since 1.7.0
	 *
	 * @param string $text The text.
	 *
	 * @return string[]
	 */
	private static function characters( string $text ): array {
		$chars = '' === $text ? [] : preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );

		return is_array( $chars ) ? $chars : str_split( $text );
	}

	/**
	 * Masks the values under secret header and key names, up to MAX_DEPTH
	 * levels deep. Objects come back as arrays (see object_data()); an
	 * object met again inside itself becomes `(circular)`, and every value
	 * past the first MAX_VALUES becomes `(too much data)`.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $data Anything a log line carries.
	 *
	 * @return mixed The same shape.
	 */
	public static function mask_data( $data ) {
		$walk = self::walk();

		return self::mask_data_at( $data, 0, $walk );
	}

	/**
	 * Masks data by name at a depth, for mask_data().
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $data  The data.
	 * @param int   $depth How deep $data sits.
	 * @param array $walk  The walk so far, from walk().
	 *
	 * @return mixed
	 */
	private static function mask_data_at( $data, int $depth, array &$walk ) {
		list( $data, $left, $done ) = self::enter( $data, $depth, $walk );

		if ( ! $done && is_array( $data ) ) {
			$out = [];
			foreach ( $data as $key => $value ) {
				$name = is_string( $key ) ? strtolower( $key ) : '';

				if ( '' !== $name && ( in_array( $name, self::HEADER_NAMES, true ) || in_array( $name, self::KEY_NAMES, true ) ) ) {
					$out[ $key ] = self::mask_named( $name, $value, $depth + 1, $walk );
					continue;
				}

				$out[ $key ] = self::mask_data_at( $value, $depth + 1, $walk );
			}
			$data = $out;
		}

		self::leave( $left, $walk );

		return $data;
	}

	/**
	 * A new walk through data: the objects on the current path, and how
	 * many more values may be looked at.
	 *
	 * @since 1.7.0
	 *
	 * @return array{path: array<int, true>, left: int}
	 */
	private static function walk(): array {
		return [
			'path' => [],
			'left' => self::MAX_VALUES,
		];
	}

	/**
	 * Steps into one value of a walk.
	 *
	 * Counts it against MAX_VALUES, turns an object into its data and puts
	 * it on the path, and stops at an object already on the path or at
	 * MAX_DEPTH.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $data  The value.
	 * @param int   $depth How deep it sits.
	 * @param array $walk  The walk so far.
	 *
	 * @return array{0: mixed, 1: int|null, 2: bool} The value to go on with,
	 *         the object id to take off the path afterwards (leave()), and
	 *         true when the value is a stand-in to keep as it is.
	 */
	private static function enter( $data, int $depth, array &$walk ): array {
		if ( --$walk['left'] < 0 ) {
			return [ self::TOO_MUCH, null, true ];
		}

		$id = null;
		if ( is_object( $data ) ) {
			$id = spl_object_id( $data );
			if ( isset( $walk['path'][ $id ] ) ) {
				return [ self::CIRCULAR, null, true ];
			}

			$walk['path'][ $id ] = true;
			$data                = self::object_data( $data );
		}

		if ( is_array( $data ) && $depth >= self::MAX_DEPTH ) {
			self::leave( $id, $walk );

			return [ self::TOO_DEEP, null, true ];
		}

		return [ $data, $id, false ];
	}

	/**
	 * Takes an object off the walk's path once its data is done.
	 *
	 * @since 1.7.0
	 *
	 * @param int|null $id   The object id enter() gave, or null.
	 * @param array    $walk The walk.
	 *
	 * @return void
	 */
	private static function leave( ?int $id, array &$walk ): void {
		if ( null !== $id ) {
			unset( $walk['path'][ $id ] );
		}
	}

	/**
	 * What of an object is logged.
	 *
	 * - An exception or error: its class, message and code, never its
	 *   trace (which can hold call arguments).
	 * - An HTTP response (WordPress's or Requests'): its address, status,
	 *   headers and body (masked by name like any body), and cookie names;
	 *   never Requests' raw response text.
	 * - Anything with a public to_array() or getAll(), or JsonSerializable:
	 *   what that gives.
	 * - Any other object: all its properties, private and protected too.
	 *
	 * @since 1.7.0
	 *
	 * @param object $data The object.
	 *
	 * @return mixed
	 */
	private static function object_data( $data ) {
		try {
			if ( $data instanceof Throwable ) {
				return [
					'class'   => get_class( $data ),
					'message' => $data->getMessage(),
					'code'    => $data->getCode(),
				];
			}

			if ( $data instanceof \WpOrg\Requests\Response || $data instanceof Requests_Response ) {
				return self::http_response( $data->url, $data->status_code, $data->headers, $data->body, $data->cookies );
			}

			if ( $data instanceof WP_HTTP_Requests_Response ) {
				$response = $data->get_response_object();

				return self::http_response( $response->url, $data->get_status(), $data->get_headers(), $data->get_data(), $data->get_cookies() );
			}

			if ( is_callable( [ $data, 'to_array' ] ) ) {
				$out = $data->to_array();
			} elseif ( is_callable( [ $data, 'getAll' ] ) ) {
				$out = $data->getAll();
			} elseif ( $data instanceof JsonSerializable ) {
				$out = $data->jsonSerialize();
			} else {
				return self::properties( $data );
			}

			return is_object( $out ) ? self::properties( $out ) : $out;
		} catch ( Throwable $e ) {
			return '(' . get_class( $data ) . ')';
		}
	}

	/**
	 * The logged parts of an HTTP response.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $url     Its address.
	 * @param mixed $status  Its status code.
	 * @param mixed $headers Its headers (array or headers dictionary).
	 * @param mixed $body    Its body.
	 * @param mixed $cookies Its cookies (objects with a name).
	 *
	 * @return array
	 */
	private static function http_response( $url, $status, $headers, $body, $cookies ): array {
		$names = [];
		foreach ( is_array( $cookies ) || $cookies instanceof Traversable ? $cookies : [] as $key => $cookie ) {
			$names[] = is_object( $cookie ) && isset( $cookie->name ) && is_scalar( $cookie->name ) ? (string) $cookie->name : (string) $key;
		}

		return [
			'url'     => is_string( $url ) ? self::mask_url( $url ) : $url,
			'status'  => $status,
			'headers' => is_object( $headers ) && is_callable( [ $headers, 'getAll' ] ) ? $headers->getAll() : $headers,
			'body'    => self::mask_body( $body ),
			'cookies' => $names,
		];
	}

	/**
	 * Every property of an object, private and protected ones too, by name.
	 * When a name repeats (a parent's private property), the first is kept.
	 *
	 * @since 1.7.0
	 *
	 * @param object $data The object.
	 *
	 * @return array
	 */
	private static function properties( $data ): array {
		$out = [];

		foreach ( (array) $data as $key => $value ) {
			// (array) names a private property "\0Class\0name", a protected one "\0*\0name".
			if ( is_string( $key ) && '' !== $key && "\0" === $key[0] ) {
				$key = (string) substr( $key, (int) strrpos( $key, "\0" ) + 1 );
			}

			if ( ! array_key_exists( $key, $out ) ) {
				$out[ $key ] = $value;
			}
		}

		return $out;
	}

	/**
	 * Masks a request or response body by name.
	 *
	 * Arrays and objects go through mask_data(). A string that is a JSON
	 * object or list comes back decoded, masked by name, as data, so it is
	 * logged as nested JSON. A form-encoded string (`a=b&c=d`, no spaces)
	 * keeps every byte except the values under secret names. Any other
	 * string comes back as it is.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $body The body.
	 *
	 * @return mixed
	 */
	public static function mask_body( $body ) {
		if ( ! is_string( $body ) ) {
			return self::mask_data( $body );
		}

		$trimmed = trim( $body );
		$first   = substr( $trimmed, 0, 1 );
		$last    = substr( $trimmed, -1 );

		if ( ( '{' === $first && '}' === $last ) || ( '[' === $first && ']' === $last ) ) {
			$decoded = json_decode( $trimmed, true, 512, JSON_BIGINT_AS_STRING );

			if ( is_array( $decoded ) ) {
				return self::mask_data( $decoded );
			}
		}

		if ( 1 === preg_match( '/^[^=&\s]+=[^&\s]*(?:&[^=&\s]+=[^&\s]*)*$/D', $body ) ) {
			return self::mask_query( $body, array_merge( self::HEADER_NAMES, self::KEY_NAMES ) );
		}

		return $body;
	}

	/**
	 * Masks the query parameters of an address whose names are secret keys
	 * (KEY_NAMES), such as `?access_token=`. The rest stays as it is.
	 *
	 * @since 1.7.0
	 *
	 * @param string $url The address.
	 */
	public static function mask_url( string $url ): string {
		$hash     = strpos( $url, '#' );
		$fragment = false === $hash ? '' : substr( $url, $hash );
		$rest     = false === $hash ? $url : substr( $url, 0, $hash );
		$question = strpos( $rest, '?' );

		if ( false === $question ) {
			return $url;
		}

		return substr( $rest, 0, $question + 1 ) . self::mask_query( substr( $rest, $question + 1 ), self::KEY_NAMES ) . $fragment;
	}

	/**
	 * Masks, in place, the values of `name=value` pairs whose name (or its
	 * last `[key]`) is one of $names. Every other byte stays.
	 *
	 * @since 1.7.0
	 *
	 * @param string   $query The pairs, joined by `&`.
	 * @param string[] $names Lower-case secret names.
	 */
	private static function mask_query( string $query, array $names ): string {
		$pairs = explode( '&', $query );

		foreach ( $pairs as $i => $pair ) {
			$eq = strpos( $pair, '=' );
			if ( false === $eq ) {
				continue;
			}

			$name = strtolower( urldecode( substr( $pair, 0, $eq ) ) );
			if ( 1 === preg_match( '/\[([^\[\]]*)\]$/', $name, $m ) ) {
				$name = $m[1];
			}

			if ( in_array( $name, $names, true ) ) {
				$pairs[ $i ] = substr( $pair, 0, $eq + 1 ) . self::mask_secret( urldecode( substr( $pair, $eq + 1 ) ) );
			}
		}

		return implode( '&', $pairs );
	}

	/**
	 * Masks every secret the site holds, plus the extra ones, wherever they
	 * appear in the text: as they are, URL-encoded, and with `/` escaped for
	 * JSON. Longest first, so a short secret never breaks a longer one.
	 *
	 * @since 1.7.0
	 *
	 * @param string   $text  The log text.
	 * @param string[] $extra Further secrets to mask in this text only.
	 */
	public static function mask_text( string $text, array $extra = [] ): string {
		return (string) self::mask_values( $text, array_merge( self::secrets(), $extra ) );
	}

	/**
	 * Masks exactly the given secrets in every string of $data, however deep
	 * (keys stay as they are): as they are, URL-encoded, and as JSON writes
	 * them. Reads no filter, so a caller that already holds the site's
	 * secrets (from secrets()) can mask many values with one lookup.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed    $data    A string, or data holding strings. Objects come back as arrays.
	 * @param string[] $secrets The secrets to mask.
	 *
	 * @return mixed The same shape.
	 */
	public static function mask_values( $data, array $secrets ) {
		$forms = self::forms( $secrets );

		if ( [] === $forms ) {
			return $data;
		}

		$walk = self::walk();

		return self::replace_forms( $data, $forms, 0, $walk );
	}

	/**
	 * The written forms of each secret, longest first, so a short secret
	 * never breaks a longer one.
	 *
	 * @since 1.7.0
	 *
	 * @param array $secrets The secrets.
	 *
	 * @return array<string, string> Written form => its mask.
	 */
	private static function forms( array $secrets ): array {
		$forms = [];

		foreach ( $secrets as $secret ) {
			if ( ! is_string( $secret ) || strlen( $secret ) < self::MIN_TEXT_SECRET_LENGTH ) {
				continue;
			}

			$forms[] = $secret;
			$forms[] = rawurlencode( $secret );
			$forms[] = str_replace( '/', '\/', $secret );
			// As JSON writes it, with `"` and `\` escaped, slashes and all.
			$forms[] = substr( (string) wp_json_encode( $secret, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), 1, -1 );
			$forms[] = substr( (string) wp_json_encode( $secret ), 1, -1 );
		}

		$forms = array_values( array_unique( array_filter( $forms, 'strlen' ) ) );

		usort(
			$forms,
			static function ( string $a, string $b ): int {
				return strlen( $b ) <=> strlen( $a );
			}
		);

		$out = [];
		foreach ( $forms as $form ) {
			$out[ $form ] = self::mask_secret( $form );
		}

		return $out;
	}

	/**
	 * Replaces the written forms in every string of $data.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed                 $data  The data.
	 * @param array<string, string> $forms Written form => its mask.
	 * @param int                   $depth How deep $data sits.
	 * @param array                 $walk  The walk so far, from walk().
	 *
	 * @return mixed
	 */
	private static function replace_forms( $data, array $forms, int $depth, array &$walk ) {
		list( $data, $left, $done ) = self::enter( $data, $depth, $walk );

		if ( ! $done && is_string( $data ) ) {
			$data = strtr( $data, $forms );
		} elseif ( ! $done && is_array( $data ) ) {
			$out = [];
			foreach ( $data as $key => $value ) {
				$out[ $key ] = self::replace_forms( $value, $forms, $depth + 1, $walk );
			}
			$data = $out;
		}

		self::leave( $left, $walk );

		return $data;
	}

	/**
	 * The secrets this site holds now: core's own plus the ones add-ons
	 * register. Strings only, each once.
	 *
	 * What the epicforms_log_secrets filter returns is kept for the rest of
	 * the request, per owner, so it runs once per owner however many lines
	 * are written. It runs again when the filter's callbacks change, when
	 * an option, transient or owner setting is stored (see reset()), and
	 * always when the owner can't be told: nothing is kept for an unknown
	 * owner, and it never gets another owner's list. Core's own secrets
	 * are owner settings, so an unknown owner gets none of them.
	 *
	 * @since 1.7.0
	 *
	 * @return string[]
	 */
	public static function secrets(): array {
		try {
			$owner = Epicformbuilder_Owner::current();
			$own   = [ Epicformbuilder_Services_Spam_Check_Keys::secret() ];
		} catch ( Epicformbuilder_Owner_Unknown $e ) {
			$owner = null;
			$own   = [];
		}

		list( $print, $callbacks ) = self::filter_print();

		if ( null !== $owner && isset( self::$cache[ $owner ] ) && $print === self::$cache[ $owner ]['print'] ) {
			$added = self::$cache[ $owner ]['secrets'];
		} else {
			/**
			 * Filters the secrets the site holds, so they are masked wherever
			 * they appear in a log line.
			 *
			 * @since 1.7.0
			 *
			 * @param string[] $secrets Secrets the site holds now, masked wherever they appear in a log line.
			 */
			$added = apply_filters( 'epicforms_log_secrets', [] );
			$added = is_array( $added ) ? $added : [];

			if ( null !== $owner ) {
				self::$cache[ $owner ] = [
					'print'     => $print,
					// Holding the callbacks keeps their objects alive, so a new
					// closure can't reuse an id in $print.
					'callbacks' => $callbacks,
					'secrets'   => $added,
				];
			}
		}

		return array_values(
			array_unique(
				array_filter(
					array_merge( $added, $own ),
					static function ( $secret ): bool {
						return is_string( $secret ) && '' !== $secret;
					}
				)
			)
		);
	}

	/**
	 * Forgets the secrets kept by secrets(), for every owner.
	 *
	 * Runs whenever an option, a transient or an owner setting is stored or
	 * deleted, and from Epicformbuilder_Services_Logger::reset(). An add-on
	 * that keeps a secret anywhere else calls it after storing one.
	 *
	 * @since 1.7.0
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$cache = [];
	}

	/**
	 * Hooks reset() on WordPress's option and transient writes.
	 *
	 * @since 1.7.0
	 *
	 * @return void
	 */
	public static function hooks(): void {
		$actions = [ 'added_option', 'updated_option', 'deleted_option', 'deleted_transient', 'deleted_site_transient', 'add_site_option', 'update_site_option', 'delete_site_option' ];

		// WordPress 6.8 renamed setted_(site_)transient, and deprecates the old names.
		if ( version_compare( get_bloginfo( 'version' ), '6.8', '>=' ) ) {
			array_push( $actions, 'set_transient', 'set_site_transient' );
		} else {
			array_push( $actions, 'setted_transient', 'setted_site_transient' );
		}

		foreach ( $actions as $action ) {
			add_action( $action, [ self::class, 'reset' ], 10, 0 );
		}
	}

	/**
	 * Which callbacks the epicforms_log_secrets filter has now.
	 *
	 * @since 1.7.0
	 *
	 * @return array{0: string, 1: array} A print of the callbacks, and the callbacks.
	 */
	private static function filter_print(): array {
		global $wp_filter;

		$hook = $wp_filter['epicforms_log_secrets'] ?? null;
		if ( ! $hook instanceof WP_Hook ) {
			return [ '', [] ];
		}

		$parts = [];
		foreach ( $hook->callbacks as $priority => $callbacks ) {
			$parts[] = $priority . ':' . implode( ',', array_keys( $callbacks ) );
		}

		return [ implode( '|', $parts ), $hook->callbacks ];
	}

	/**
	 * Masks a value found under a secret name; lists and nested data are
	 * masked leaf by leaf.
	 *
	 * @since 1.7.0
	 *
	 * @param string $name  The lower-case secret name.
	 * @param mixed  $value The value under it.
	 * @param int    $depth How deep $value sits.
	 * @param array  $walk  The walk so far, from walk().
	 *
	 * @return mixed
	 */
	private static function mask_named( string $name, $value, int $depth, array &$walk ) {
		list( $value, $left, $done ) = self::enter( $value, $depth, $walk );

		if ( ! $done && is_array( $value ) ) {
			$out = [];
			foreach ( $value as $k => $v ) {
				$out[ $k ] = self::mask_named( $name, $v, $depth + 1, $walk );
			}
			$value = $out;
		} elseif ( ! $done && is_scalar( $value ) ) {
			$value = 'authorization' === $name
				? self::mask_authorization( (string) $value )
				: self::mask_secret( (string) $value );
		}

		self::leave( $left, $walk );

		return $value;
	}

	/**
	 * `Basic <b64>` becomes `Basic <user>:<masked password>` (decoded),
	 * `Bearer <token>` keeps the scheme, anything else is masked whole. The
	 * scheme is kept as it was written, case and spacing included.
	 *
	 * @since 1.7.0
	 *
	 * @param string $value The Authorization header value.
	 */
	private static function mask_authorization( string $value ): string {
		if ( preg_match( '/^(Basic\s+)(\S+)$/i', $value, $m ) ) {
			$decoded = base64_decode( $m[2], true );

			if ( false !== $decoded && false !== strpos( $decoded, ':' ) ) {
				list( $user, $password ) = explode( ':', $decoded, 2 );

				return $m[1] . $user . ':' . self::mask_secret( $password );
			}

			// Already decoded, such as a value masked once before: keep the user, mask the rest.
			if ( false === $decoded && false !== strpos( $m[2], ':' ) ) {
				list( $user, $password ) = explode( ':', $m[2], 2 );

				return $m[1] . $user . ':' . self::mask_secret( $password );
			}
		}

		if ( preg_match( '/^(Bearer\s+)(\S+)$/i', $value, $m ) ) {
			return $m[1] . self::mask_secret( $m[2] );
		}

		return self::mask_secret( $value );
	}
}
