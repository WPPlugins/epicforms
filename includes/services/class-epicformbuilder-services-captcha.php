<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-captcha-recaptcha.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-captcha-turnstile.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-captcha-hcaptcha.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/class-epicformbuilder-services-logger.php';
require_once __DIR__ . '/class-epicformbuilder-services-captcha-alert.php';

/**
 * Captchas: Google reCAPTCHA v3, Cloudflare Turnstile and hCaptcha.
 *
 * One verification path for all three. Right before a protected form
 * submits, the public form gets the provider's token and posts it to the
 * public verify route, bound to the form load's signed submission token.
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
	 * Key the public form JSON uses to mark the one captcha core checks.
	 *
	 * @var string
	 */
	public const PUBLIC_FLAG = 'verifiedByCore';

	/**
	 * Transient prefix; completed with the submission UID.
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
	 * Transient caching which providers some published form uses.
	 *
	 * @var string
	 */
	public const PROVIDERS_TRANSIENT = 'epicforms_captcha_providers';

	/**
	 * Each provider: component, model, name and siteverify endpoint.
	 *
	 * @var array<string, array{component: string, model: string, name: string, url: string}>
	 */
	private const PROVIDERS = [
		Epicformbuilder_Models_Form_Json_Action_Captcha_Recaptcha::PROVIDER => [
			'component' => Epicformbuilder_Models_Form_Json_Action::TYPE_RECAPTCHA_V3,
			'model'     => Epicformbuilder_Models_Form_Json_Action_Captcha_Recaptcha::class,
			'name'      => 'Google reCAPTCHA',
			'url'       => 'https://www.google.com/recaptcha/api/siteverify',
		],
		Epicformbuilder_Models_Form_Json_Action_Captcha_Turnstile::PROVIDER => [
			'component' => Epicformbuilder_Models_Form_Json_Action::TYPE_TURNSTILE,
			'model'     => Epicformbuilder_Models_Form_Json_Action_Captcha_Turnstile::class,
			'name'      => 'Cloudflare Turnstile',
			'url'       => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
		],
		Epicformbuilder_Models_Form_Json_Action_Captcha_Hcaptcha::PROVIDER => [
			'component' => Epicformbuilder_Models_Form_Json_Action::TYPE_HCAPTCHA,
			'model'     => Epicformbuilder_Models_Form_Json_Action_Captcha_Hcaptcha::class,
			'name'      => 'hCaptcha',
			'url'       => 'https://api.hcaptcha.com/siteverify',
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
	 * Component name => provider slug.
	 *
	 * @return array<string, string>
	 */
	public static function components(): array {
		return array_combine( array_column( self::PROVIDERS, 'component' ), array_keys( self::PROVIDERS ) );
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
	 * The captcha core checks for a form, from its hydrated actions: the
	 * first active one hydrated with a core provider model that has a site
	 * key. Without a site key the public form can't show the check, so the
	 * form counts as unprotected rather than sending every lead to spam.
	 * A missing secret still counts: the check is then `unavailable`.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action[] $actions The form's actions.
	 *
	 * @return Epicformbuilder_Models_Form_Json_Action_Captcha|null
	 */
	public static function core_action( array $actions ): ?Epicformbuilder_Models_Form_Json_Action_Captcha {
		foreach ( $actions as $action ) {
			if (
				$action instanceof Epicformbuilder_Models_Form_Json_Action_Captcha
				&& isset( self::PROVIDERS[ $action::PROVIDER ] )
				&& $action->active
				&& '' !== trim( $action->site_key )
			) {
				return $action;
			}
		}

		return null;
	}

	/**
	 * The captcha core checks for a form, or null.
	 *
	 * @param Epicformbuilder_Models_Form $form The form.
	 *
	 * @return Epicformbuilder_Models_Form_Json_Action_Captcha|null
	 */
	public static function form_action( $form ): ?Epicformbuilder_Models_Form_Json_Action_Captcha {
		return isset( $form->json->actions ) && is_array( $form->json->actions ) ? self::core_action( $form->json->actions ) : null;
	}

	/**
	 * The public form's view of a captcha action core checks: what the
	 * browser needs to show it and nothing else, plus the flag that tells
	 * the public form this is the captcha the server checks.
	 *
	 * @param array $action The action as an array, credentials already removed.
	 *
	 * @return array
	 */
	public static function for_public( array $action ): array {
		$public = array_intersect_key( $action, array_flip( [ 'id', 'component', 'label', 'hook', 'active', 'siteKey' ] ) );

		$public[ self::PUBLIC_FLAG ] = true;

		return $public;
	}

	/**
	 * Handles the public verify route for one submission: checks the
	 * visitor's token with the provider and records the result.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Captcha $action    The form's captcha.
	 * @param string                                          $uid       Submission UID.
	 * @param string                                          $token     The provider's token from the browser.
	 * @param string                                          $remote_ip The visitor's IP address.
	 *
	 * @return array{result: string, code: string} What was recorded.
	 */
	public static function verify( Epicformbuilder_Models_Form_Json_Action_Captcha $action, string $uid, string $token, string $remote_ip ): array {
		$provider = $action::PROVIDER;
		$existing = self::peek( $uid );

		// A retry after a failed submission resends the same, already
		// spent token: a pass already earned for this submission stands.
		if ( null !== $existing && self::RESULT_PASS === $existing['result'] ) {
			return [
				'result' => $existing['result'],
				'code'   => $existing['code'],
			];
		}

		if ( '' === $token || strlen( $token ) > self::MAX_TOKEN_LENGTH ) {
			$outcome = [
				'result' => self::RESULT_FAIL,
				'code'   => '' === $token ? 'missing-input-response' : 'invalid-input-response',
			];
		} elseif ( '' === trim( $action->site_secret ) ) {
			// Nothing to check with, and the visitor did nothing wrong.
			$outcome = [
				'result' => self::RESULT_UNAVAILABLE,
				'code'   => 'missing-input-secret',
			];
		} else {
			$outcome = self::classify( $provider, self::siteverify( $action, $token, $remote_ip ), $action );
		}

		// Never downgrade: an `unavailable` stays when a resent token fails.
		if ( null !== $existing && self::RESULT_UNAVAILABLE === $existing['result'] && self::RESULT_FAIL === $outcome['result'] ) {
			$outcome = [
				'result' => $existing['result'],
				'code'   => $existing['code'],
			];
		}

		set_transient(
			self::TRANSIENT_PREFIX . $uid,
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
	 * @param Epicformbuilder_Models_Form_Json_Action_Captcha $action    The captcha.
	 * @param string                                          $token     The visitor's token.
	 * @param string                                          $remote_ip The visitor's IP address.
	 *
	 * @return array|WP_Error The HTTP response.
	 */
	private static function siteverify( Epicformbuilder_Models_Form_Json_Action_Captcha $action, string $token, string $remote_ip ) {
		$body = [
			'secret'   => $action->site_secret,
			'response' => $token,
		];

		if ( '' !== $remote_ip ) {
			$body['remoteip'] = $remote_ip;
		}

		if ( Epicformbuilder_Models_Form_Json_Action_Captcha_Hcaptcha::PROVIDER === $action::PROVIDER ) {
			// hCaptcha then also checks the key belongs to the secret.
			$body['sitekey'] = $action->site_key;
		}

		return wp_safe_remote_post(
			self::PROVIDERS[ $action::PROVIDER ]['url'],
			[
				'timeout' => self::TIMEOUT,
				'body'    => $body,
			]
		);
	}

	/**
	 * Turns a siteverify response into `pass`, `fail` or `unavailable`.
	 *
	 * @param string                                          $provider Provider slug.
	 * @param array|WP_Error                                  $response The HTTP response.
	 * @param Epicformbuilder_Models_Form_Json_Action_Captcha $action   The captcha (threshold for reCAPTCHA).
	 *
	 * @return array{result: string, code: string}
	 */
	public static function classify( string $provider, $response, Epicformbuilder_Models_Form_Json_Action_Captcha $action ): array {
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

		$hostname = strtolower( trim( (string) ( $body['hostname'] ?? '' ) ) );

		// hCaptcha answers `not-provided` under heavy load: nothing to compare.
		if ( '' !== $hostname && 'not-provided' !== $hostname && ! self::hostname_allowed( $hostname ) ) {
			return $outcome( self::RESULT_FAIL, 'hostname-mismatch' );
		}

		if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Captcha_Recaptcha ) {
			if ( self::RECAPTCHA_ACTION !== ( $body['action'] ?? '' ) ) {
				return $outcome( self::RESULT_FAIL, 'action-mismatch' );
			}

			if ( ! isset( $body['score'] ) || ! is_numeric( $body['score'] ) ) {
				// Not a v3 key: the owner's setup, not the visitor.
				return $outcome( self::RESULT_UNAVAILABLE, 'missing-score' );
			}

			if ( (float) $body['score'] < (float) $action->threshold ) {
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
		 * is ignored.
		 *
		 * @since 1.2.0
		 *
		 * @param string[] $hosts Allowed hostnames.
		 */
		$hosts = (array) apply_filters( 'epicforms_captcha_hostnames', array_values( array_unique( $hosts ) ) );

		$normal = static fn( $host ) => preg_replace( '/^www\./', '', rtrim( strtolower( trim( (string) $host ) ), '.' ) );

		return in_array( $normal( $hostname ), array_map( $normal, $hosts ), true );
	}

	/**
	 * The recorded result for a submission, without consuming it.
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return array{result: string, provider: string, code: string}|null
	 */
	private static function peek( string $uid ): ?array {
		$record = get_transient( self::TRANSIENT_PREFIX . $uid );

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

		delete_transient( self::TRANSIENT_PREFIX . $uid );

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

		$provider = $action::PROVIDER;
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
			// The entry goes to the inbox, saying it couldn't be checked.
			$submission->captcha_unchecked = $provider;

			Epicformbuilder_Services_Captcha_Alert::record( $form, Epicformbuilder_Services_Captcha_Alert::OUTCOME_UNAVAILABLE, $provider, $record['code'] );

			Epicformbuilder_Services_Logger::log(
				sprintf( '%1$s could not check submission %2$s (%3$s); it went to the inbox.', self::name( $provider ), $submission->uid, $record['code'] ),
				Epicformbuilder_Services_Logger::LEVEL_ERROR
			);

			return null;
		}

		Epicformbuilder_Services_Captcha_Alert::record( $form, Epicformbuilder_Services_Captcha_Alert::OUTCOME_SPAM, $provider );

		return $provider;
	}

	/**
	 * Providers some published form has configured (active, with a site
	 * key), whoever handles them. Cached; forgotten on publish and delete.
	 *
	 * @return string[] Provider slugs.
	 */
	public static function configured_providers(): array {
		$cached = get_transient( self::PROVIDERS_TRANSIENT );

		if ( is_array( $cached ) ) {
			return array_values( array_intersect( self::providers(), $cached ) );
		}

		$components = self::components();
		$found      = [];
		$forms      = new Epicformbuilder_Repositories_Forms( new Epicformbuilder_Factories_Form() );
		$start      = 0;
		$batch      = 100;

		do {
			$rows = $forms->published_json( $start, $batch );

			foreach ( $rows as $json ) {
				$data = json_decode( (string) $json, true );

				foreach ( (array) ( $data['actions'] ?? [] ) as $action ) {
					$component = is_array( $action ) ? (string) ( $action['component'] ?? '' ) : '';

					if (
						isset( $components[ $component ] )
						&& ! empty( $action['active'] )
						&& '' !== trim( (string) ( $action['siteKey'] ?? '' ) )
					) {
						$found[ $components[ $component ] ] = true;
					}
				}
			}

			$start += $batch;
			$more   = count( $rows ) === $batch && $start < 10000;
		} while ( $more );

		$providers = array_values( array_intersect( self::providers(), array_keys( $found ) ) );

		set_transient( self::PROVIDERS_TRANSIENT, $providers, DAY_IN_SECONDS );

		return $providers;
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
		delete_transient( self::PROVIDERS_TRANSIENT );
	}
}
