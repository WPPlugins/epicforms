<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The site's spam check keys (since 1.5.0): one service, one site key, one
 * secret and one reCAPTCHA score for the whole site, used by every form that
 * has the Spam check action. Since 1.6.0 they belong to the current owner
 * (`Epicformbuilder_Owner_Settings`): save() writes the current owner's, so an
 * add-on can call it inside `Epicformbuilder_Owner::run_as()`.
 *
 * The service, site key and score live in the `epicforms_settings` setting.
 * The secret has a setting of its own that is never autoloaded and never
 * returned by a REST read; `for_admin()` says only whether one is saved.
 */
class Epicformbuilder_Services_Spam_Check_Keys {

	public const SERVICES = [ 'turnstile', 'hcaptcha', 'recaptcha' ];

	public const OPTION_SECRET = 'epicforms_spam_check_secret';

	/**
	 * The site key in use before the last change of service or key, and when
	 * it changed, so a page left open across the change isn't sent to Spam.
	 */
	public const OPTION_PREVIOUS = 'epicforms_spam_check_previous';

	public const SETTING_SERVICE   = 'spam_check_service';
	public const SETTING_SITE_KEY  = 'spam_check_site_key';
	public const SETTING_THRESHOLD = 'spam_check_threshold';

	public const DEFAULT_THRESHOLD = 0.5;

	/**
	 * The site's service slug, or '' for none (unset or unknown).
	 */
	public static function service(): string {
		$service = self::settings()[ self::SETTING_SERVICE ] ?? '';

		return is_string( $service ) && in_array( $service, self::SERVICES, true ) ? $service : '';
	}

	/**
	 * The site's public site key, or ''.
	 *
	 * @return string
	 */
	public static function site_key(): string {
		$key = self::settings()[ self::SETTING_SITE_KEY ] ?? '';

		return is_string( $key ) ? $key : '';
	}

	/**
	 * The site's secret, or ''. Server use only: never sent to a browser.
	 *
	 * @return string
	 */
	public static function secret(): string {
		$secret = Epicformbuilder_Owner_Settings::get( self::OPTION_SECRET, '' );

		return is_string( $secret ) ? $secret : '';
	}

	/**
	 * The reCAPTCHA v3 score a visitor needs, 0.0–1.0.
	 */
	public static function threshold(): float {
		$threshold = self::settings()[ self::SETTING_THRESHOLD ] ?? null;

		if ( ! is_numeric( $threshold ) ) {
			return self::DEFAULT_THRESHOLD;
		}

		return max( 0.0, min( 1.0, (float) $threshold ) );
	}

	/**
	 * Service, site key and secret are all set.
	 */
	public static function configured(): bool {
		return '' !== self::service() && '' !== self::site_key() && '' !== self::secret();
	}

	/**
	 * Saves the site's keys. A null secret keeps the stored one; service ''
	 * clears everything. Changing the service or the site key records the
	 * previous site key and the time of the change.
	 *
	 * @param string      $service   One of SERVICES, or '' for none.
	 * @param string      $site_key  The public site key.
	 * @param string|null $secret    The secret, or null to keep the saved one.
	 * @param float       $threshold reCAPTCHA v3 score, 0.0–1.0.
	 */
	public static function save( string $service, string $site_key, ?string $secret, float $threshold ): void {
		if ( ! in_array( $service, self::SERVICES, true ) ) {
			$service = '';
		}

		$old_service  = self::service();
		$old_site_key = self::site_key();

		if ( '' === $service ) {
			$site_key = '';
			$secret   = '';
		}

		$site_key = trim( $site_key );

		if ( '' !== $old_site_key && ( $old_service !== $service || $old_site_key !== $site_key ) ) {
			self::write_private_option(
				self::OPTION_PREVIOUS,
				[
					'site_key'   => $old_site_key,
					'changed_at' => time(),
				]
			);
		}

		$settings                            = self::settings();
		$settings[ self::SETTING_SERVICE ]   = $service;
		$settings[ self::SETTING_SITE_KEY ]  = $site_key;
		$settings[ self::SETTING_THRESHOLD ] = max( 0.0, min( 1.0, $threshold ) );
		Epicformbuilder_Owner_Settings::update( 'epicforms_settings', $settings );
		Epicformbuilder_Services_Settings::reset();

		if ( null !== $secret ) {
			if ( '' === $secret ) {
				Epicformbuilder_Owner_Settings::delete( self::OPTION_SECRET );
			} else {
				self::write_private_option( self::OPTION_SECRET, trim( $secret ) );
			}
		}
	}

	/**
	 * Error codes meaning the service refused the secret (or, for hCaptcha,
	 * the site key and secret don't belong together).
	 */
	private const REJECTED_CODES = [ 'invalid-input-secret', 'missing-input-secret', 'sitekey-secret-mismatch' ];

	/**
	 * Asks the service whether it accepts these keys, by checking a dummy
	 * token. Only Cloudflare looks at the secret first (a bad one gets
	 * "invalid secret", with HTTP 400). hCaptcha and Google refuse the dummy
	 * token before they read the secret (seen with real keys, 2026-11-27),
	 * so for them the best this gives is 'unconfirmed'; confirm() with a
	 * real token from the owner's browser settles it.
	 *
	 * @param string $service  One of SERVICES.
	 * @param string $site_key The public site key.
	 * @param string $secret   The secret.
	 *
	 * @return string 'valid' (Turnstile only), 'unconfirmed', 'rejected' or 'unreachable'.
	 */
	public static function check_keys( string $service, string $site_key, string $secret ): string {
		$url = Epicformbuilder_Services_Captcha::siteverify_url( $service );

		if ( '' === $url ) {
			return 'rejected';
		}

		$body = [
			'secret'   => $secret,
			'response' => 'epicforms-key-check',
		];

		if ( 'hcaptcha' === $service ) {
			$body['sitekey'] = $site_key;
		}

		$response = wp_safe_remote_post(
			$url,
			Epicformbuilder_Services_Http::args(
				[
					'timeout' => Epicformbuilder_Services_Captcha::TIMEOUT,
					'body'    => $body,
				],
				// Not saved yet, so not among the site's secrets: hide it in this request's log lines.
				[ $secret ]
			)
		);

		if ( is_wp_error( $response ) ) {
			return 'unreachable';
		}

		$code   = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$errors = is_array( $data ) && isset( $data['error-codes'] ) && is_array( $data['error-codes'] ) ? $data['error-codes'] : [];

		// Read the codes first: Cloudflare refuses a wrong secret with HTTP 400.
		if ( array_intersect( self::REJECTED_CODES, $errors ) ) {
			return 'rejected';
		}

		if ( $code < 200 || $code >= 300 || ! is_array( $data ) || ! array_key_exists( 'success', $data ) ) {
			return 'unreachable';
		}

		// Only Cloudflare reads the secret before the token.
		return 'turnstile' === $service ? 'valid' : 'unconfirmed';
	}

	/**
	 * Checks the keys with a real token the owner's browser just got with
	 * the site key, in Settings. The token is fresh and the owner's own, so
	 * any refusal means the keys don't work: Google answers a wrong secret
	 * with invalid-input-response, and a key paired with another key's
	 * secret with invalid-keys; hCaptcha says sitekey-secret-mismatch.
	 *
	 * @param string $service  One of SERVICES.
	 * @param string $site_key The public site key.
	 * @param string $secret   The secret.
	 * @param string $token    The token from the owner's browser.
	 *
	 * @return string 'valid', 'rejected' or 'unreachable'.
	 */
	public static function confirm( string $service, string $site_key, string $secret, string $token ): string {
		$url = Epicformbuilder_Services_Captcha::siteverify_url( $service );

		if ( '' === $url ) {
			return 'rejected';
		}

		$body = [
			'secret'   => $secret,
			'response' => $token,
		];

		if ( 'hcaptcha' === $service ) {
			$body['sitekey'] = $site_key;
		}

		$response = wp_safe_remote_post(
			$url,
			Epicformbuilder_Services_Http::args(
				[
					'timeout' => Epicformbuilder_Services_Captcha::TIMEOUT,
					'body'    => $body,
				],
				// Not saved yet, so not among the site's secrets: hide it in this request's log lines.
				[ $secret ]
			)
		);

		if ( is_wp_error( $response ) ) {
			return 'unreachable';
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $data ) || ! array_key_exists( 'success', $data ) ) {
			return 'unreachable';
		}

		return true === $data['success'] ? 'valid' : 'rejected';
	}

	/**
	 * The site key in use before the last change, and when it changed.
	 *
	 * @return array{site_key: string, changed_at: int}|null
	 */
	public static function previous(): ?array {
		$previous = Epicformbuilder_Owner_Settings::get( self::OPTION_PREVIOUS, null );

		if ( ! is_array( $previous ) || ! isset( $previous['site_key'], $previous['changed_at'] ) ) {
			return null;
		}

		return [
			'site_key'   => (string) $previous['site_key'],
			'changed_at' => (int) $previous['changed_at'],
		];
	}

	/**
	 * What the dashboard may see: never the secret itself.
	 *
	 * `formsUsing` counts the published forms with an active Spam check.
	 *
	 * @return array{service: string, siteKey: string, threshold: float, hasSecret: bool, formsUsing: int}
	 */
	public static function for_admin(): array {
		return [
			'service'    => self::service(),
			'siteKey'    => self::site_key(),
			'threshold'  => self::threshold(),
			'hasSecret'  => '' !== self::secret(),
			'formsUsing' => Epicformbuilder_Services_Captcha::published_forms_using(),
		];
	}

	/**
	 * The current owner's plugin settings, read from the store itself (the
	 * settings service caches them per request).
	 *
	 * @return array
	 */
	private static function settings(): array {
		$settings = Epicformbuilder_Owner_Settings::get( 'epicforms_settings', [] );

		return is_array( $settings ) ? $settings : [];
	}

	/**
	 * Writes a setting that is never autoloaded.
	 *
	 * @param string $name  Option name.
	 * @param mixed  $value Option value.
	 */
	private static function write_private_option( string $name, $value ): void {
		Epicformbuilder_Owner_Settings::update( $name, $value, false );
	}
}
