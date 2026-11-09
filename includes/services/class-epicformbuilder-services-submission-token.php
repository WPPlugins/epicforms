<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/class-epicformbuilder-models-submission-token.php';

use Symfony\Component\Uid\Uuid;

/**
 * Issues and verifies submission tokens.
 *
 * A submission UID is handed to the browser before the submission exists, so
 * that uploads and payments can be attached to it. Signing that UID is what
 * lets every later endpoint check the identifier was really issued by this
 * site, for this form, and has not expired — without writing a database row
 * for the many form views that are never submitted.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Submission_Token {

	/**
	 * Option holding the HMAC secret.
	 *
	 * Deliberately not a WordPress salt: rotating salts must not invalidate
	 * every in-flight form, and rotating this value on its own is a usable
	 * incident response.
	 *
	 * @var string
	 */
	public const SECRET_OPTION = 'epicforms_submission_token_secret';

	/**
	 * Default lifetime in seconds.
	 *
	 * Must comfortably exceed the time to fill a long form and upload large
	 * files.
	 *
	 * @var int
	 */
	public const DEFAULT_TTL = DAY_IN_SECONDS;

	/**
	 * Issues a token for a form.
	 *
	 * @since 1.0.0
	 *
	 * @param string $form_uid Form the token is valid for.
	 *
	 * @return string
	 */
	public static function issue( string $form_uid ): string {
		/**
		 * Filters the submission token lifetime in seconds.
		 *
		 * @since 1.0.0
		 *
		 * @param int    $ttl      Lifetime in seconds.
		 * @param string $form_uid Form the token is being issued for.
		 */
		$ttl = (int) apply_filters( 'epicforms_submission_token_ttl', self::DEFAULT_TTL, $form_uid );

		$now = time();

		// `iat` (since 1.2.0) is signed with the rest, so the spam verdict can
		// tell how soon after loading the form a submission was sent without
		// trusting the browser's clock.
		$payload = wp_json_encode(
			[
				'uid'  => Uuid::v4()->toRfc4122(),
				'form' => $form_uid,
				'exp'  => $now + $ttl,
				'iat'  => $now,
			]
		);

		$encoded = self::base64url_encode( $payload );

		return $encoded . '.' . self::base64url_encode( self::sign( $encoded ) );
	}

	/**
	 * Verifies a token and returns its claims.
	 *
	 * @since 1.0.0
	 *
	 * @param string $token Token as issued.
	 *
	 * @return Epicformbuilder_Models_Submission_Token|null Null when invalid,
	 *                                                      tampered or expired.
	 */
	public static function verify( string $token ): ?Epicformbuilder_Models_Submission_Token {
		$parts = explode( '.', $token );

		if ( 2 !== count( $parts ) ) {
			return null;
		}

		list( $encoded, $signature ) = $parts;

		$expected = self::base64url_decode( $signature );

		if ( '' === $expected || ! hash_equals( self::sign( $encoded ), $expected ) ) {
			return null;
		}

		$claims = json_decode( self::base64url_decode( $encoded ), true );

		if ( ! is_array( $claims ) ) {
			return null;
		}

		if ( ! isset( $claims['uid'], $claims['form'], $claims['exp'] ) ) {
			return null;
		}

		if ( (int) $claims['exp'] <= time() ) {
			return null;
		}

		return new Epicformbuilder_Models_Submission_Token(
			(string) $claims['uid'],
			(string) $claims['form'],
			(int) $claims['exp'],
			isset( $claims['iat'] ) && is_int( $claims['iat'] ) ? $claims['iat'] : null
		);
	}

	/**
	 * Returns the HMAC secret, creating it on first use.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function secret(): string {
		$secret = get_option( self::SECRET_OPTION );

		if ( ! is_string( $secret ) || '' === $secret ) {
			$secret = bin2hex( random_bytes( 32 ) );
			update_option( self::SECRET_OPTION, $secret, false );
		}

		return $secret;
	}

	/**
	 * Signs the encoded payload.
	 *
	 * @since 1.0.0
	 *
	 * @param string $encoded Base64url encoded payload.
	 *
	 * @return string Raw binary signature.
	 */
	private static function sign( string $encoded ): string {
		return hash_hmac( 'sha256', $encoded, self::secret(), true );
	}

	/**
	 * Encodes a value using the URL-safe base64 alphabet.
	 *
	 * @param string $value Raw value.
	 *
	 * @return string
	 */
	private static function base64url_encode( string $value ): string {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- base64url encoding of a signed token, not obfuscation.
		return rtrim( strtr( base64_encode( $value ), '+/', '-_' ), '=' );
	}

	/**
	 * Decodes a value using the URL-safe base64 alphabet.
	 *
	 * @param string $value Base64url encoded value.
	 *
	 * @return string Empty string when the input is not valid base64url.
	 */
	private static function base64url_decode( string $value ): string {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- base64url decoding of a signed token, not obfuscation.
		$decoded = base64_decode( strtr( $value, '-_', '+/' ), true );

		return false === $decoded ? '' : $decoded;
	}
}
