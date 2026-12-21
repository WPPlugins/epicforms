<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-spam-check.php';
require_once __DIR__ . '/class-epicformbuilder-services-spam-check-keys.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/class-epicformbuilder-services-logger.php';
require_once __DIR__ . '/class-epicformbuilder-services-captcha-alert.php';

/**
 * The spam check: Google reCAPTCHA v3, Cloudflare Turnstile or hCaptcha,
 * whichever the site uses (Settings → Spam protection, since 1.5.0), on the
 * forms that carry the Spam check action.
 *
 * One verification path for all three. When a protected form is
 * submitted, the public form runs the service hidden and posts its token
 * (or "unsure") to the public verify route, bound to the form load's signed submission token.
 * The server checks it with the provider and records `pass`, `fail` or
 * `unavailable` for that submission UID in a short-lived transient. The
 * spam verdict then reads and consumes the record:
 *
 * - `pass`: inbox.
 * - `fail` (the provider judged this visitor: low score, an invalid,
 *   expired or reused token, another site's hostname, the wrong action):
 *   spam, with the provider's slug as the reason.
 * - no record (the script was blocked, or a bot posted straight to the
 *   submission endpoint): spam, reason `captcha_missing`.
 * - `unavailable` (not the visitor's fault: the provider can't be reached
 *   or answered something unreadable, a wrong or missing secret, a code
 *   this version doesn't know): inbox, with a "couldn't be checked" note
 *   and the captcha problem alert.
 *
 * Nobody is refused: suspected spam is stored in the spam folder and the
 * visitor sees the normal success message.
 *
 * Only forms with a captcha configured ever contact a provider.
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Captcha {

	public const RESULT_PASS        = 'pass';
	public const RESULT_FAIL        = 'fail';
	public const RESULT_UNAVAILABLE = 'unavailable';

	/**
	 * Spam reason for a protected form submitted without a verification
	 * record.
	 *
	 * @var string
	 */
	public const REASON_MISSING = 'captcha_missing';

	/**
	 * Spam reason for a visitor the service wasn't sure about: it wanted to
	 * show a challenge, which visitors never see (since 1.5.0).
	 *
	 * @var string
	 */
	public const REASON_UNSURE = 'captcha_unsure';

	/**
	 * Record code: the browser reported the service wanted a challenge.
	 *
	 * @var string
	 */
	public const CODE_CHALLENGE_REQUIRED = 'challenge-required';

	/**
	 * Record code: the page was opened before the site's keys changed.
	 *
	 * @var string
	 */
	public const CODE_SETTINGS_CHANGED = 'settings-changed';

	/**
	 * Record code: the browser used a site key that isn't the site's.
	 *
	 * @var string
	 */
	public const CODE_SITE_KEY_MISMATCH = 'site-key-mismatch';

	/**
	 * Google's free monthly quota is used up: it answers "success, 0.9" with
	 * a quota message, so nothing was checked.
	 */
	public const CODE_OVER_QUOTA = 'over-quota';

	/**
	 * Added to the service in an inbox entry's "couldn't be checked" note
	 * when the reason was the quota.
	 */
	private const UNCHECKED_QUOTA = '_quota';

	/**
	 * Added to the service in an inbox entry's "couldn't be checked" note
	 * when the visitor's page was opened before the keys changed: the
	 * service was never asked, so "couldn't be reached" would be wrong.
	 */
	private const UNCHECKED_SETTINGS = '_settings';

	/**
	 * Longest site key accepted from the browser.
	 *
	 * @var int
	 */
	public const MAX_SITE_KEY_LENGTH = 200;

	/**
	 * Key the public form JSON uses to mark the one captcha core checks.
	 *
	 * @var string
	 */
	public const PUBLIC_FLAG = 'verifiedByCore';

	/**
	 * Transient prefix; completed with the submission UID, then scoped by
	 * Epicformbuilder_Owner::key().
	 *
	 * @var string
	 */
	public const TRANSIENT_PREFIX = 'epicforms_captcha_';

	/**
	 * How long a verification record waits for its submission.
	 *
	 * @var int
	 */
	public const RECORD_TTL = 10 * MINUTE_IN_SECONDS;

	/**
	 * Verify calls allowed per IP per minute (the submission endpoint's budget).
	 *
	 * @var int
	 */
	public const RATE_LIMIT = 30;

	/**
	 * Seconds to wait for a provider.
	 *
	 * @var int
	 */
	public const TIMEOUT = 5;

	/**
	 * The action name the public form passes to grecaptcha.execute().
	 *
	 * @var string
	 */
	public const RECAPTCHA_ACTION = 'submit';

	/**
	 * Longest token accepted. Turnstile's are at most 2048 characters;
	 * hCaptcha's are longer.
	 *
	 * @var int
	 */
	public const MAX_TOKEN_LENGTH = 16384;

	/**
	 * Transient caching which providers some published form uses (scoped by
	 * Epicformbuilder_Owner::key()).
	 *
	 * @var string
	 */
	public const PROVIDERS_TRANSIENT = 'epicforms_captcha_providers';

	/**
	 * Each provider: name and siteverify endpoint.
	 *
	 * @var array<string, array{name: string, url: string}>
	 */
	private const PROVIDERS = [
		'recaptcha' => [
			'name' => 'Google reCAPTCHA',
			'url'  => 'https://www.google.com/recaptcha/api/siteverify',
		],
		'turnstile' => [
			'name' => 'Cloudflare Turnstile',
			'url'  => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
		],
		'hcaptcha'  => [
			'name' => 'hCaptcha',
			'url'  => 'https://api.hcaptcha.com/siteverify',
		],
	];

	/**
	 * Siteverify error codes about the visitor's token: the visitor failed.
	 * Every other code (the secret, the key, the request, the provider
	 * itself, or one this version doesn't know) means the check couldn't be
	 * made, so the entry goes to the inbox. Checked against each provider's
	 * documentation, November 2026:
	 *
	 * - reCAPTCHA: developers.google.com/recaptcha/docs/verify (unavailable:
	 *   missing-input-secret, invalid-input-secret, bad-request).
	 * - Turnstile: developers.cloudflare.com/turnstile/get-started/server-side-validation
	 *   (unavailable: missing-input-secret, invalid-input-secret, bad-request,
	 *   internal-error).
	 * - hCaptcha: docs.hcaptcha.com/#siteverify-error-codes-table (unavailable:
	 *   missing-input-secret, invalid-input-secret, bad-request,
	 *   missing-remoteip, invalid-remoteip, not-using-dummy-passcode,
	 *   sitekey-secret-mismatch).
	 *
	 * @var array<string, string[]>
	 */
	private const VISITOR_CODES = [
		'recaptcha' => [ 'missing-input-response', 'invalid-input-response', 'timeout-or-duplicate' ],
		'turnstile' => [ 'missing-input-response', 'invalid-input-response', 'timeout-or-duplicate' ],
		'hcaptcha'  => [ 'missing-input-response', 'invalid-input-response', 'expired-input-response', 'already-seen-response' ],
	];

	/**
	 * Provider slugs, in the order the editor suggests them.
	 *
	 * @return string[]
	 */
	public static function providers(): array {
		return [ 'turnstile', 'hcaptcha', 'recaptcha' ];
	}

	/**
	 * A provider's siteverify endpoint, or '' for an unknown slug.
	 *
	 * @param string $provider Provider slug.
	 *
	 * @return string
	 */
	public static function siteverify_url( string $provider ): string {
		return self::PROVIDERS[ $provider ]['url'] ?? '';
	}

	/**
	 * A provider's display name, e.g. "Cloudflare Turnstile".
	 *
	 * @param string $provider Provider slug.
	 *
	 * @return string
	 */
	public static function name( string $provider ): string {
		return self::PROVIDERS[ $provider ]['name'] ?? $provider;
	}

	/**
	 * Whether any value in a successful answer, other than the hostname and
	 * action the site chose, mentions a quota.
	 *
	 * @param array $body Decoded siteverify answer.
	 *
	 * @return bool
	 */
	private static function mentions_quota( array $body ): bool {
		unset( $body['hostname'], $body['action'] );

		$found = false;

		array_walk_recursive(
			$body,
			static function ( $value ) use ( &$found ) {
				if ( is_string( $value ) && false !== stripos( $value, 'quota' ) ) {
					$found = true;
				}
			}
		);

		return $found;
	}

	/**
	 * An inbox entry's "couldn't be checked" note, as the admin shows it.
	 *
	 * @param string $stored The note: the service, plus `_quota` when Google's
	 *                       free quota was the reason, or `_settings` when the
	 *                       page was opened before the keys changed.
	 *
	 * @return array{provider: string, name: string, reason: string} `reason`
	 *         is 'quota', 'settings_changed', or '' (the service couldn't be
	 *         reached or reported a problem with the keys).
	 */
	public static function unchecked_note( string $stored ): array {
		$reasons = [
			self::UNCHECKED_QUOTA    => 'quota',
			self::UNCHECKED_SETTINGS => 'settings_changed',
		];

		foreach ( $reasons as $suffix => $reason ) {
			if ( strlen( $stored ) > strlen( $suffix ) && substr( $stored, -strlen( $suffix ) ) === $suffix ) {
				$provider = substr( $stored, 0, -strlen( $suffix ) );

				return [
					'provider' => $provider,
					'name'     => self::name( $provider ),
					'reason'   => $reason,
				];
			}
		}

		return [
			'provider' => $stored,
			'name'     => self::name( $stored ),
			'reason'   => '',
		];
	}

	/**
	 * The Spam check core runs for a form, from its hydrated actions: the
	 * first active one, while the site has a service and a site key. Without
	 * them the public form can't run the check, so the form counts as
	 * unprotected rather than sending every lead to spam. A missing secret
	 * still counts: the check is then `unavailable`.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action[] $actions The form's actions.
	 *
	 * @return Epicformbuilder_Models_Form_Json_Action_Spam_Check|null
	 */
	public static function core_action( array $actions ): ?Epicformbuilder_Models_Form_Json_Action_Spam_Check {
		if ( '' === Epicformbuilder_Services_Spam_Check_Keys::service() || '' === Epicformbuilder_Services_Spam_Check_Keys::site_key() ) {
			return null;
		}

		foreach ( $actions as $action ) {
			if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Spam_Check && $action->active ) {
				return $action;
			}
		}

		return null;
	}

	/**
	 * The Spam check core runs for a form, or null.
	 *
	 * @param Epicformbuilder_Models_Form $form The form.
	 *
	 * @return Epicformbuilder_Models_Form_Json_Action_Spam_Check|null
	 */
	public static function form_action( $form ): ?Epicformbuilder_Models_Form_Json_Action_Spam_Check {
		return isset( $form->json->actions ) && is_array( $form->json->actions ) ? self::core_action( $form->json->actions ) : null;
	}

	/**
	 * The public form's view of the Spam check: the action's own fields,
	 * the site's service and public site key, and the flag that tells the
	 * public form this is the check the server verifies. Never the secret.
	 *
	 * @param array $action The action as an array, credentials already removed.
	 *
	 * @return array
	 */
	public static function for_public( array $action ): array {
		$public = array_intersect_key( $action, array_flip( [ 'id', 'component', 'label', 'hook', 'active', 'message' ] ) );

		$public['service']           = Epicformbuilder_Services_Spam_Check_Keys::service();
		$public['siteKey']           = Epicformbuilder_Services_Spam_Check_Keys::site_key();
		$public[ self::PUBLIC_FLAG ] = true;

		return $public;
	}

	/**
	 * Handles the public verify route for one submission: checks what the
	 * browser reports (the service's token, or that the service was unsure)
	 * and records the result. The service, keys and score are the site's.
	 *
	 * @param string   $uid           Submission UID.
	 * @param string   $token         The service's token from the browser ('' when unsure).
	 * @param bool     $unsure        The service wanted to show a challenge.
	 * @param string   $sent_site_key The site key the browser used.
	 * @param int|null $issued_at     When the form load's submission token was issued.
	 * @param string   $remote_ip     The visitor's IP address.
	 *
	 * @return array{result: string, code: string} What was recorded.
	 */
	public static function verify( string $uid, string $token, bool $unsure, string $sent_site_key, ?int $issued_at, string $remote_ip ): array {
		$provider = Epicformbuilder_Services_Spam_Check_Keys::service();
		$existing = self::peek( $uid );

		// A retry after a failed submission resends the same, already
		// spent token: a pass already earned for this submission stands.
		if ( null !== $existing && self::RESULT_PASS === $existing['result'] ) {
			return [
				'result' => $existing['result'],
				'code'   => $existing['code'],
			];
		}

		if ( Epicformbuilder_Services_Spam_Check_Keys::site_key() !== $sent_site_key ) {
			$previous = Epicformbuilder_Services_Spam_Check_Keys::previous();

			// Only a page opened before the owner changed the keys, still using
			// the key it was given, is let through unchecked. Any other key is
			// a fail, so a made-up key can't skip the check.
			$outcome = null !== $previous
				&& '' !== $previous['site_key']
				&& $sent_site_key === $previous['site_key']
				&& null !== $issued_at
				&& $issued_at < $previous['changed_at']
				? [
					'result' => self::RESULT_UNAVAILABLE,
					'code'   => self::CODE_SETTINGS_CHANGED,
				]
				: [
					'result' => self::RESULT_FAIL,
					'code'   => self::CODE_SITE_KEY_MISMATCH,
				];
		} elseif ( $unsure ) {
			// Faking this only sends the entry to spam.
			$outcome = [
				'result' => self::RESULT_FAIL,
				'code'   => self::CODE_CHALLENGE_REQUIRED,
			];
		} elseif ( '' === $token || strlen( $token ) > self::MAX_TOKEN_LENGTH ) {
			$outcome = [
				'result' => self::RESULT_FAIL,
				'code'   => '' === $token ? 'missing-input-response' : 'invalid-input-response',
			];
		} elseif ( '' === Epicformbuilder_Services_Spam_Check_Keys::secret() ) {
			// Nothing to check with, and the visitor did nothing wrong.
			$outcome = [
				'result' => self::RESULT_UNAVAILABLE,
				'code'   => 'missing-input-secret',
			];
		} else {
			$outcome = self::classify( $provider, self::siteverify( $provider, $token, $remote_ip ), Epicformbuilder_Services_Spam_Check_Keys::threshold() );
		}

		// Never downgrade: an `unavailable` stays when a resent token fails.
		if ( null !== $existing && self::RESULT_UNAVAILABLE === $existing['result'] && self::RESULT_FAIL === $outcome['result'] ) {
			$outcome = [
				'result' => $existing['result'],
				'code'   => $existing['code'],
			];
		}

		set_transient(
			Epicformbuilder_Owner::key( self::TRANSIENT_PREFIX . $uid ),
			[
				'result'   => $outcome['result'],
				'provider' => $provider,
				'code'     => $outcome['code'],
			],
			self::RECORD_TTL
		);

		return $outcome;
	}

	/**
	 * Calls the provider's siteverify endpoint.
	 *
	 * @param string $provider  Provider slug.
	 * @param string $token     The visitor's token.
	 * @param string $remote_ip The visitor's IP address.
	 *
	 * @return array|WP_Error The HTTP response.
	 */
	private static function siteverify( string $provider, string $token, string $remote_ip ) {
		$body = [
			'secret'   => Epicformbuilder_Services_Spam_Check_Keys::secret(),
			'response' => $token,
		];

		if ( '' !== $remote_ip ) {
			$body['remoteip'] = $remote_ip;
		}

		if ( 'hcaptcha' === $provider ) {
			// hCaptcha then also checks the key belongs to the secret.
			$body['sitekey'] = Epicformbuilder_Services_Spam_Check_Keys::site_key();
		}

		return wp_safe_remote_post(
			self::PROVIDERS[ $provider ]['url'],
			Epicformbuilder_Services_Http::args(
				[
					'timeout' => self::TIMEOUT,
					'body'    => $body,
				]
			)
		);
	}

	/**
	 * Turns a siteverify response into `pass`, `fail` or `unavailable`.
	 *
	 * @param string         $provider  Provider slug.
	 * @param array|WP_Error $response  The HTTP response.
	 * @param float          $threshold The reCAPTCHA v3 score needed.
	 *
	 * @return array{result: string, code: string}
	 */
	public static function classify( string $provider, $response, float $threshold ): array {
		$outcome = static fn( string $result, string $code ) => [
			'result' => $result,
			'code'   => substr( $code, 0, 64 ),
		];

		if ( is_wp_error( $response ) ) {
			return $outcome( self::RESULT_UNAVAILABLE, 'http-error' );
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $body ) || ! array_key_exists( 'success', $body ) ) {
			return $outcome( self::RESULT_UNAVAILABLE, 'unreadable-response' );
		}

		if ( true !== $body['success'] ) {
			$codes = array_values( array_filter( array_map( 'strval', (array) ( $body['error-codes'] ?? [] ) ) ) );

			if ( [] === $codes ) {
				return $outcome( self::RESULT_UNAVAILABLE, 'no-error-code' );
			}

			$visitor = self::VISITOR_CODES[ $provider ] ?? [];

			// Any code that isn't about the visitor's token (a key problem,
			// the provider's own fault, an unknown code) wins: a real lead in
			// the inbox costs less than one hidden in spam.
			foreach ( $codes as $code ) {
				if ( ! in_array( $code, $visitor, true ) ) {
					return $outcome( self::RESULT_UNAVAILABLE, $code );
				}
			}

			return $outcome( self::RESULT_FAIL, $codes[0] );
		}

		// Over its free quota Google fails open: "success" with a static 0.9
		// and "Over free quota." in an undocumented field. Nothing was checked.
		if ( 'recaptcha' === $provider && self::mentions_quota( $body ) ) {
			return $outcome( self::RESULT_UNAVAILABLE, self::CODE_OVER_QUOTA );
		}

		$hostname = strtolower( trim( (string) ( $body['hostname'] ?? '' ) ) );

		// hCaptcha answers `not-provided` under heavy load: nothing to compare.
		if ( '' !== $hostname && 'not-provided' !== $hostname && ! self::hostname_allowed( $hostname ) ) {
			return $outcome( self::RESULT_FAIL, 'hostname-mismatch' );
		}

		if ( 'recaptcha' === $provider ) {
			if ( self::RECAPTCHA_ACTION !== ( $body['action'] ?? '' ) ) {
				return $outcome( self::RESULT_FAIL, 'action-mismatch' );
			}

			if ( ! isset( $body['score'] ) || ! is_numeric( $body['score'] ) ) {
				// Not a v3 key: the owner's setup, not the visitor.
				return $outcome( self::RESULT_UNAVAILABLE, 'missing-score' );
			}

			if ( (float) $body['score'] < $threshold ) {
				return $outcome( self::RESULT_FAIL, 'low-score' );
			}
		}

		return $outcome( self::RESULT_PASS, '' );
	}

	/**
	 * Whether a captcha was solved on this site. A leading `www.` is
	 * ignored on both sides.
	 *
	 * @param string $hostname Hostname the provider reported.
	 *
	 * @return bool
	 */
	public static function hostname_allowed( string $hostname ): bool {
		$hosts = array_filter(
			[
				wp_parse_url( home_url(), PHP_URL_HOST ),
				wp_parse_url( site_url(), PHP_URL_HOST ),
			]
		);

		/**
		 * Filters the hostnames a captcha may be solved on.
		 *
		 * The provider reports where the visitor solved the check; anywhere
		 * else means the token was made for another site. Defaults to the
		 * site's home and WordPress addresses. Add the others a site is
		 * served on (another domain for a language, say). A leading `www.`
		 * is ignored, and a parent domain of an allowed host counts too.
		 *
		 * @since 1.2.0
		 *
		 * @param string[] $hosts Allowed hostnames.
		 */
		$hosts = (array) apply_filters( 'epicforms_captcha_hostnames', array_values( array_unique( $hosts ) ) );

		$normal   = static fn( $host ) => preg_replace( '/^www\./', '', rtrim( strtolower( trim( (string) $host ) ), '.' ) );
		$reported = $normal( $hostname );
		$hosts    = array_map( $normal, $hosts );

		if ( in_array( $reported, $hosts, true ) ) {
			return true;
		}

		// hCaptcha reports the domain registered in its dashboard: a site on
		// forms.example.com gets `example.com`. A parent domain of an allowed
		// host is the same site; a bare top-level domain never is.
		if ( false === strpos( $reported, '.' ) ) {
			return false;
		}

		$tail = '.' . $reported;

		foreach ( $hosts as $host ) {
			if ( substr( (string) $host, -strlen( $tail ) ) === $tail ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The recorded result for a submission, without consuming it.
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return array{result: string, provider: string, code: string}|null
	 */
	private static function peek( string $uid ): ?array {
		$record = get_transient( Epicformbuilder_Owner::key( self::TRANSIENT_PREFIX . $uid ) );

		if ( ! is_array( $record ) || ! in_array( $record['result'] ?? '', [ self::RESULT_PASS, self::RESULT_FAIL, self::RESULT_UNAVAILABLE ], true ) ) {
			return null;
		}

		return [
			'result'   => (string) $record['result'],
			'provider' => (string) ( $record['provider'] ?? '' ),
			'code'     => (string) ( $record['code'] ?? '' ),
		];
	}

	/**
	 * Reads and removes the recorded result for a submission.
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return array{result: string, provider: string, code: string}|null
	 */
	public static function consume( string $uid ): ?array {
		$record = self::peek( $uid );

		delete_transient( Epicformbuilder_Owner::key( self::TRANSIENT_PREFIX . $uid ) );

		return $record;
	}

	/**
	 * The spam verdict's captcha check (see Epicformbuilder_Services_Spam_Verdict::checks()).
	 *
	 * @param Epicformbuilder_Models_Submission $submission The submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 * @param array                             $context    Request context.
	 *
	 * @return string|null A spam reason, or null for the inbox.
	 */
	public static function check( $submission, $form, array $context ): ?string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- checks() contract.
		$action = self::form_action( $form );

		if ( null === $action ) {
			return null;
		}

		$provider = Epicformbuilder_Services_Spam_Check_Keys::service();
		$record   = self::consume( (string) $submission->uid );

		if ( null === $record ) {
			Epicformbuilder_Services_Captcha_Alert::record( $form, Epicformbuilder_Services_Captcha_Alert::OUTCOME_SPAM, $provider );

			return self::REASON_MISSING;
		}

		$provider = '' !== $record['provider'] && isset( self::PROVIDERS[ $record['provider'] ] ) ? $record['provider'] : $provider;

		if ( self::RESULT_PASS === $record['result'] ) {
			Epicformbuilder_Services_Captcha_Alert::record( $form, Epicformbuilder_Services_Captcha_Alert::OUTCOME_PASS, $provider );

			return null;
		}

		if ( self::RESULT_UNAVAILABLE === $record['result'] ) {
			// The page was open across a change of keys: the entry goes to the
			// inbox saying so, with nothing to fix.
			if ( self::CODE_SETTINGS_CHANGED === $record['code'] ) {
				$submission->captcha_unchecked = $provider . self::UNCHECKED_SETTINGS;

				return null;
			}

			// The entry goes to the inbox, saying it couldn't be checked.
			$submission->captcha_unchecked = self::CODE_OVER_QUOTA === $record['code'] ? $provider . self::UNCHECKED_QUOTA : $provider;

			Epicformbuilder_Services_Captcha_Alert::record( $form, Epicformbuilder_Services_Captcha_Alert::OUTCOME_UNAVAILABLE, $provider, $record['code'] );

			Epicformbuilder_Services_Logger::error(
				'epicforms_spam_check_unavailable',
				sprintf( '%1$s could not check submission %2$s (%3$s); it went to the inbox.', self::name( $provider ), $submission->uid, $record['code'] ),
				[
					'provider'   => self::name( $provider ),
					'submission' => $submission->uid,
					'reason'     => $record['code'],
				]
			);

			return null;
		}

		Epicformbuilder_Services_Captcha_Alert::record( $form, Epicformbuilder_Services_Captcha_Alert::OUTCOME_SPAM, $provider );

		return self::CODE_CHALLENGE_REQUIRED === $record['code'] ? self::REASON_UNSURE : $provider;
	}

	/**
	 * The site's service, while some published form has an active Spam
	 * check action and the site has a service; otherwise none. Cached;
	 * forgotten on publish, delete and a change of keys.
	 *
	 * @return string[] Provider slugs.
	 */
	public static function configured_providers(): array {
		$service = Epicformbuilder_Services_Spam_Check_Keys::service();

		if ( '' === $service ) {
			return [];
		}

		$cached = get_transient( Epicformbuilder_Owner::key( self::PROVIDERS_TRANSIENT ) );

		if ( is_array( $cached ) ) {
			return array_values( array_intersect( [ $service ], $cached ) );
		}

		$providers = self::published_forms_using() > 0 ? [ $service ] : [];

		set_transient( Epicformbuilder_Owner::key( self::PROVIDERS_TRANSIENT ), $providers, DAY_IN_SECONDS );

		return $providers;
	}

	/**
	 * How many published forms have an active Spam check action.
	 *
	 * @return int
	 */
	public static function published_forms_using(): int {
		$count = 0;
		$forms = new Epicformbuilder_Repositories_Forms( new Epicformbuilder_Factories_Form() );
		$start = 0;
		$batch = 100;

		do {
			$rows = $forms->published_json( $start, $batch );

			foreach ( $rows as $json ) {
				$data = json_decode( (string) $json, true );

				foreach ( (array) ( $data['actions'] ?? [] ) as $action ) {
					if (
						is_array( $action )
						&& Epicformbuilder_Models_Form_Json_Action::TYPE_SPAM_CHECK === ( $action['component'] ?? '' )
						&& ! empty( $action['active'] )
					) {
						++$count;
						break;
					}
				}
			}

			$start += $batch;
			$more   = count( $rows ) === $batch && $start < 10000;
		} while ( $more );

		return $count;
	}

	/**
	 * Names of the providers some published form uses, for the suggested
	 * privacy-policy text.
	 *
	 * @return string[]
	 */
	public static function configured_provider_names(): array {
		return array_map( [ self::class, 'name' ], self::configured_providers() );
	}

	/**
	 * Forgets which providers forms use (a form was published or deleted).
	 *
	 * @return void
	 */
	public static function forget_configured_providers(): void {
		delete_transient( Epicformbuilder_Owner::key( self::PROVIDERS_TRANSIENT ) );
	}
}
