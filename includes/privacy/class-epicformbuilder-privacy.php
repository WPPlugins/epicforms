<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-privacy-exporter.php';
require_once __DIR__ . '/class-epicformbuilder-privacy-eraser.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-captcha.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-alerts.php';

/**
 * Connects Epic Forms to the WordPress privacy tools.
 *
 * The site owner is the data controller and carries the legal duty; this
 * class is what makes it possible for them to discharge it, by putting
 * Epic Forms' data within reach of Tools -> Export/Erase Personal Data.
 *
 * This is the only file that touches WordPress privacy APIs, and it is
 * registered unconditionally: answering a data subject request is not a
 * premium feature.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/privacy
 */
class Epicformbuilder_Privacy {

	/**
	 * Key both the exporter and the eraser register under.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public const KEY = 'epicforms';

	/**
	 * Registers the personal data exporter.
	 *
	 * @since 1.0.0
	 *
	 * @param array $exporters Registered exporters.
	 *
	 * @return array
	 */
	public function register_exporters( array $exporters ): array {
		$exporters[ self::KEY ] = [
			'exporter_friendly_name' => __( 'Epic Forms', 'epicforms' ),
			'callback'               => [ Epicformbuilder_Privacy_Exporter::class, 'export' ],
		];

		return $exporters;
	}

	/**
	 * Registers the personal data eraser.
	 *
	 * @since 1.0.0
	 *
	 * @param array $erasers Registered erasers.
	 *
	 * @return array
	 */
	public function register_erasers( array $erasers ): array {
		$erasers[ self::KEY ] = [
			'eraser_friendly_name' => __( 'Epic Forms', 'epicforms' ),
			'callback'             => [ Epicformbuilder_Privacy_Eraser::class, 'erase' ],
		];

		return $erasers;
	}

	/**
	 * What the exporter and the eraser answer when the owner is unknown:
	 * WordPress shows the message on the request's row.
	 *
	 * @since 1.6.0
	 *
	 * @return WP_Error
	 */
	public static function owner_unknown(): WP_Error {
		return new WP_Error(
			Epicformbuilder_Owner_REST::ERROR,
			__( 'Forms and entries on this site are managed per owner, so Epic Forms can’t export or erase their personal data here.', 'epicforms' ),
			[ 'status' => 403 ]
		);
	}

	/**
	 * Suggests privacy policy text for the site owner.
	 *
	 * The third-party paragraph lists only addons that are actually active,
	 * and captcha and alert providers only once a published form uses them, so a site
	 * without Stripe is not told it shares data with Stripe.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function add_policy_content(): void {
		// The text names services an owner's forms use: none to tell for an
		// owner nobody can tell (since 1.6.0).
		if ( ! Epicformbuilder_Owner::known() ) {
			return;
		}

		$content = '<p class="privacy-policy-tutorial">' . esc_html__(
			'This suggested text covers the data Epic Forms stores. Edit it to match how you actually use your forms.',
			'epicforms'
		) . '</p>';

		$content .= '<p>' . esc_html__(
			'When you submit a form on this site, we store the answers you entered, the date and time of your submission, and the form version you used. We keep this so we can read and respond to your submission.',
			'epicforms'
		) . '</p>';

		$content .= '<p>' . esc_html__(
			'If you upload a file through a form, that file is stored alongside your submission.',
			'epicforms'
		) . '</p>';

		$recipients = self::third_parties();

		if ( [] !== $recipients ) {
			$content .= '<p>' . sprintf(
				/* translators: %s: comma-separated list of third party service names. */
				esc_html__( 'Depending on the form, your submission may also be sent to the following services: %s.', 'epicforms' ),
				esc_html( implode( ', ', $recipients ) )
			) . '</p>';
		}

		$content .= self::spam_check_policy();

		$content .= '<p>' . esc_html__(
			'You can ask us for a copy of the data we hold about you, or ask us to erase it. Payment records may be kept for longer where tax or accounting law requires it.',
			'epicforms'
		) . '</p>';

		$content .= '<p>' . esc_html__(
			'When something goes wrong, Epic Forms writes an error log on this site that can include what a visitor entered in the form. Error logs are deleted after 30 days.',
			'epicforms'
		) . '</p>';

		wp_add_privacy_policy_content( __( 'Epic Forms', 'epicforms' ), wp_kses_post( $content ) );
	}

	/**
	 * What the site's spam check service asks site owners to tell visitors,
	 * once a published form uses it. Empty otherwise.
	 *
	 * - Cloudflare makes a reference to its Turnstile Privacy Addendum a
	 *   condition of Invisible mode.
	 * - hCaptcha asks sites to point visitors to its privacy policy.
	 * - Google processes reCAPTCHA data as the site's processor since
	 *   2 April 2026 and asks sites to drop links to its own policy.
	 *
	 * @return string HTML paragraphs.
	 */
	private static function spam_check_policy(): string {
		try {
			$services = Epicformbuilder_Services_Captcha::configured_providers();
		} catch ( Throwable $e ) {
			Epicformbuilder_Services_Logger::log( 'The spam check could not be described for the privacy policy text: ' . $e->getMessage(), Epicformbuilder_Services_Logger::LEVEL_ERROR );
			return '';
		}

		$link = static fn( string $url, string $text ) => '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';

		switch ( $services[0] ?? '' ) {
			case 'turnstile':
				return '<p class="privacy-policy-tutorial">' . esc_html__( 'Cloudflare requires this reference to its Turnstile Privacy Addendum when your Turnstile widget uses Invisible mode.', 'epicforms' ) . '</p><p>' . sprintf(
					/* translators: %s: link to Cloudflare's Turnstile Privacy Addendum. */
					esc_html__( 'To keep spam out, our forms use Cloudflare Turnstile, which checks in the background that a person is sending the form. Cloudflare processes information about your browser and device for this, as described in its %s.', 'epicforms' ),
					$link( 'https://www.cloudflare.com/turnstile-privacy-policy/', __( 'Turnstile Privacy Addendum', 'epicforms' ) )
				) . '</p>';

			case 'hcaptcha':
				return '<p>' . sprintf(
					/* translators: 1: link to hCaptcha's privacy policy, 2: link to hCaptcha's terms. */
					esc_html__( 'To keep spam out, our forms use hCaptcha, which checks in the background that a person is sending the form. hCaptcha processes information about your browser and device for this, as described in its %1$s and %2$s.', 'epicforms' ),
					$link( 'https://www.hcaptcha.com/privacy', __( 'Privacy Policy', 'epicforms' ) ),
					$link( 'https://www.hcaptcha.com/terms', __( 'Terms of Service', 'epicforms' ) )
				) . '</p>';

			case 'recaptcha':
				return '<p>' . esc_html__( 'To keep spam out, our forms use Google reCAPTCHA, which checks in the background that a person is sending the form. Google processes information about your browser and device for this on our behalf, as our data processor.', 'epicforms' ) . '</p>';
		}

		return '';
	}

	/**
	 * Names of the third party services active addons can send data to.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	private static function third_parties(): array {
		$addons = [
			'epicforms-mailchimp/epicforms-mailchimp.php' => 'Mailchimp',
			'epicforms-googlesheets/epicforms-googlesheets.php' => 'Google Sheets',
			'epicforms-zapier/epicforms-zapier.php'       => 'Zapier',
			'epicforms-stripe/epicforms-stripe.php'       => 'Stripe',
			'epicforms-paypal/epicforms-paypal.php'       => 'PayPal',
			'epicforms-authorizenet/epicforms-authorizenet.php' => 'Authorize.net',
			'epicforms-awss3upload/epicforms-awss3upload.php' => 'Amazon S3',
			'epicforms-cloudflarer2upload/epicforms-cloudflarer2upload.php' => 'Cloudflare R2',
			'epicforms-googlecloudstorage/epicforms-googlecloudstorage.php' => 'Google Cloud Storage',
			'epicforms-recaptchav3/epicforms-recaptchav3.php' => 'Google reCAPTCHA',
		];

		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$active = [];

		foreach ( $addons as $plugin => $name ) {
			if ( is_plugin_active( $plugin ) ) {
				$active[] = $name;
			}
		}

		// Captcha providers, only where some published form uses one (since 1.2.0).
		try {
			$active = array_merge( $active, Epicformbuilder_Services_Captcha::configured_provider_names() );
		} catch ( Throwable $e ) {
			Epicformbuilder_Services_Logger::log( 'Captcha providers could not be listed for the privacy policy text: ' . $e->getMessage(), Epicformbuilder_Services_Logger::LEVEL_ERROR );
		}

		// Telegram, Slack and Discord, only where some published form sends alerts there (since 1.2.0).
		try {
			$active = array_merge( $active, Epicformbuilder_Services_Alerts::configured_provider_names() );
		} catch ( Throwable $e ) {
			Epicformbuilder_Services_Logger::log( 'Alert providers could not be listed for the privacy policy text: ' . $e->getMessage(), Epicformbuilder_Services_Logger::LEVEL_ERROR );
		}

		/**
		 * Filters the third-party services named in the suggested privacy-policy text.
		 *
		 * @since 1.1.0
		 *
		 * @param string[] $active Human-readable service names, e.g. 'Zapier'.
		 */
		$names = (array) apply_filters( 'epicforms_privacy_third_parties', $active );

		return array_values( array_unique( array_filter( $names, static fn ( $n ) => is_string( $n ) && '' !== $n ) ) );
	}
}
