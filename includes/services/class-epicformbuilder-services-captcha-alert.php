<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';

/**
 * The captcha problem alert.
 *
 * A wrong key can stop a captcha in the browser, so the server only ever
 * sees `captcha_missing`, and every real lead would sit unnoticed in spam.
 * So a dismissible notice for `manage_options` users says a form's spam
 * protection may be set up wrongly when:
 *
 * - a check came back `unavailable` (a key problem the provider reported,
 *   the provider unreachable, an unknown answer), or
 * - five submissions in a row to the form went to spam for captcha reasons
 *   (`recaptcha`, `turnstile`, `hcaptcha`, `captcha_missing`) with no
 *   captcha pass in between.
 *
 * Honeypot and too-fast catches say nothing about a key, so they neither
 * count nor break a run. Dismissing clears everything; the notice returns
 * only for new occurrences. A real attack can trip the five-in-a-row rule
 * too: the wording says "may", and a missed misconfiguration is worse.
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Captcha_Alert {

	public const OUTCOME_PASS        = 'pass';
	public const OUTCOME_SPAM        = 'spam';
	public const OUTCOME_UNAVAILABLE = 'unavailable';

	/**
	 * Option holding the per-form counters.
	 *
	 * @var string
	 */
	public const OPTION = 'epicforms_captcha_alert';

	/**
	 * Captcha spam in a row that raises the alert.
	 *
	 * @var int
	 */
	public const RUN = 5;

	/**
	 * Most forms tracked at once, so a flood can't grow the option forever.
	 *
	 * @var int
	 */
	private const MAX_FORMS = 50;

	/**
	 * Records what a protected form's captcha check found for a submission.
	 *
	 * @param Epicformbuilder_Models_Form $form     The form.
	 * @param string                      $outcome  One of the OUTCOME_* constants.
	 * @param string                      $provider Provider slug.
	 * @param string                      $code     Why it was unavailable, for the log.
	 *
	 * @return void
	 */
	public static function record( $form, string $outcome, string $provider, string $code = '' ): void {
		$uid = (string) ( $form->uid ?? '' );

		if ( '' === $uid ) {
			return;
		}

		$all   = self::all();
		$entry = $all[ $uid ] ?? [
			'streak'      => 0,
			'spam'        => 0,
			'unavailable' => 0,
			'raised'      => false,
		];

		switch ( $outcome ) {
			case self::OUTCOME_PASS:
				if ( ! isset( $all[ $uid ] ) || ( 0 === $entry['streak'] && ( $entry['raised'] || 0 === $entry['spam'] ) ) ) {
					return; // Nothing to change: no write for every good submission.
				}

				$entry['streak'] = 0;

				if ( ! $entry['raised'] ) {
					// An earlier run that never reached five is old news.
					$entry['spam'] = 0;
				}
				break;

			case self::OUTCOME_SPAM:
				++$entry['streak'];
				++$entry['spam'];

				if ( $entry['streak'] >= self::RUN ) {
					$entry['raised'] = true;
				}
				break;

			case self::OUTCOME_UNAVAILABLE:
				++$entry['unavailable'];
				$entry['raised'] = true;
				$entry['code']   = substr( sanitize_key( $code ), 0, 64 );
				break;

			default:
				return;
		}

		$entry['provider'] = sanitize_key( $provider );
		$entry['updated']  = time();

		unset( $all[ $uid ] );
		$all[ $uid ] = $entry;

		if ( count( $all ) > self::MAX_FORMS ) {
			// Forms that aren't alerting go first, oldest first.
			$quiet = array_keys( array_filter( $all, static fn( $e ) => empty( $e['raised'] ) ) );
			foreach ( array_slice( $quiet, 0, count( $all ) - self::MAX_FORMS ) as $drop ) {
				unset( $all[ $drop ] );
			}
			$all = array_slice( $all, -self::MAX_FORMS, null, true );
		}

		Epicformbuilder_Owner_Settings::update( self::OPTION, $all, true );
	}

	/**
	 * Every form's counters.
	 *
	 * @return array<string, array{streak: int, spam: int, unavailable: int, raised: bool, provider?: string, code?: string, updated?: int}>
	 */
	public static function all(): array {
		$all = Epicformbuilder_Owner_Settings::get( self::OPTION, [] );

		if ( ! is_array( $all ) ) {
			return [];
		}

		$clean = [];

		foreach ( $all as $uid => $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$clean[ (string) $uid ] = [
				'streak'      => (int) ( $entry['streak'] ?? 0 ),
				'spam'        => (int) ( $entry['spam'] ?? 0 ),
				'unavailable' => (int) ( $entry['unavailable'] ?? 0 ),
				'raised'      => ! empty( $entry['raised'] ),
				'provider'    => (string) ( $entry['provider'] ?? '' ),
				'code'        => (string) ( $entry['code'] ?? '' ),
				'updated'     => (int) ( $entry['updated'] ?? 0 ),
			];
		}

		return $clean;
	}

	/**
	 * The forms the alert is raised for, most recent first.
	 *
	 * @return array<string, array> Form uid => counters.
	 */
	public static function raised(): array {
		$raised = array_filter( self::all(), static fn( $entry ) => $entry['raised'] );

		uasort( $raised, static fn( $a, $b ) => $b['updated'] <=> $a['updated'] );

		return $raised;
	}

	/**
	 * Dismisses the alert: it comes back only for new occurrences.
	 *
	 * @return void
	 */
	public static function dismiss(): void {
		Epicformbuilder_Owner_Settings::delete( self::OPTION );
	}

	/**
	 * The alert's sentence for one form.
	 *
	 * @param string $title       Form title.
	 * @param int    $spam        Submissions that went to spam for captcha reasons.
	 * @param int    $unavailable Submissions that couldn't be checked.
	 * @param string $code        The last code the service gave.
	 *
	 * @return string
	 */
	public static function message( string $title, int $spam, int $unavailable, string $code = '' ): string {
		/* translators: %s: form title. */
		$message = sprintf( __( 'Spam protection on “%s” may be set up wrongly.', 'epicforms' ), $title );

		if ( $spam > 0 ) {
			/* translators: %d: number of submissions. */
			$message .= ' ' . sprintf( _n( '%d submission went to spam.', '%d submissions went to spam.', $spam, 'epicforms' ), $spam );
		}

		if ( $unavailable > 0 ) {
			/* translators: %d: number of submissions. */
			$message .= ' ' . sprintf( _n( '%d submission couldn’t be checked, so it went to your inbox.', '%d submissions couldn’t be checked, so they went to your inbox.', $unavailable, 'epicforms' ), $unavailable );
		}

		if ( Epicformbuilder_Services_Captcha::CODE_OVER_QUOTA === $code ) {
			return $message . ' ' . __( 'Google’s free monthly limit is used up: turn on billing in Google Cloud, or switch to Turnstile or hCaptcha in Settings → Spam protection.', 'epicforms' );
		}

		return $message . ' ' . __( 'Check your keys in Settings → Spam protection.', 'epicforms' );
	}

	/**
	 * `admin_notices` callback: the alert, for site administrators.
	 *
	 * @return void
	 */
	public static function render(): void {
		// The alert is an owner's: none to show for an owner nobody can tell (since 1.6.0).
		if ( ! current_user_can( 'manage_options' ) || ! Epicformbuilder_Owner::known() ) {
			return;
		}

		$raised = self::raised();

		if ( [] === $raised ) {
			return;
		}

		$forms = new Epicformbuilder_Repositories_Forms( new Epicformbuilder_Factories_Form() );
		$base  = admin_url( 'admin.php?page=epicforms' );
		$items = [];

		foreach ( array_slice( $raised, 0, 5, true ) as $uid => $entry ) {
			try {
				$form = $forms->get( (string) $uid );
			} catch ( Throwable $e ) {
				$form = null;
			}

			if ( ! $form instanceof Epicformbuilder_Models_Form || ! empty( $form->is_deleted ) ) {
				continue;
			}

			$title  = '' !== trim( (string) ( $form->json->title ?? '' ) ) ? (string) $form->json->title : __( 'Untitled form', 'epicforms' );
			$folder = $entry['spam'] > 0
				? [ $base . '#/form/' . rawurlencode( (string) $uid ) . '/responses?folder=spam', __( 'Open the spam folder', 'epicforms' ) ]
				: [ $base . '#/form/' . rawurlencode( (string) $uid ) . '/responses', __( 'Open the submissions', 'epicforms' ) ];

			$items[] = sprintf(
				'<p>%1$s <a href="%2$s">%3$s</a> · <a href="%4$s">%5$s</a></p>',
				esc_html( self::message( $title, $entry['spam'], $entry['unavailable'], $entry['code'] ) ),
				esc_url( $folder[0] ),
				esc_html( $folder[1] ),
				esc_url( $base . '#/editor/' . rawurlencode( (string) $uid ) . '/actions' ),
				esc_html__( 'Edit the form', 'epicforms' )
			);
		}

		if ( [] === $items ) {
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible" data-epicforms-captcha-alert="%1$s" data-nonce="%2$s">%3$s</div>',
			esc_url( rest_url( 'epicforms/' . Epicformbuilder_REST_Controller::API_VERSION . '/admin/captcha-alert/dismiss' ) ),
			esc_attr( wp_create_nonce( 'wp_rest' ) ),
			wp_kses_post( implode( '', $items ) )
		);

		// WordPress hides an is-dismissible notice on click; this makes
		// the dismissal stick.
		wp_print_inline_script_tag(
			'document.addEventListener("click",function(e){var b=e.target&&e.target.closest&&e.target.closest("[data-epicforms-captcha-alert] .notice-dismiss");if(!b)return;var n=b.closest("[data-epicforms-captcha-alert]");fetch(n.getAttribute("data-epicforms-captcha-alert"),{method:"POST",credentials:"same-origin",headers:{"X-WP-Nonce":n.getAttribute("data-nonce")}}).catch(function(){});});'
		);
	}
}
