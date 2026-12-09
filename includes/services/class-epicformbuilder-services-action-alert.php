<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The "emails failed" admin notice.
 *
 * Kept in one autoloaded option, written only when a result changes to or
 * from `failed`, so showing the notice on every admin page costs no query:
 * the keys of the rows currently failing (capped), and the latest failure.
 * The option always exists (activation and the action log migration add
 * it, empty), because looking up a missing option is a query of its own.
 *
 * - A new failure adds its row and becomes the latest.
 * - A row that stops failing (a resend went through) leaves the count; if
 *   it was the latest, the notice no longer quotes it. When nothing is left
 *   failing the notice goes.
 * - Dismissing clears everything: the notice returns only for failures
 *   after that.
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Action_Alert {

	/**
	 * Option holding the failing rows and the latest failure.
	 *
	 * @var string
	 */
	public const OPTION = 'epicforms_action_failures';

	/**
	 * Most failing rows tracked; beyond this the oldest go.
	 *
	 * @var int
	 */
	private const MAX_ROWS = 200;

	/**
	 * The stored state when nothing is failing.
	 *
	 * @var array
	 */
	private const EMPTY = [
		'rows'   => [],
		'latest' => null,
	];

	/**
	 * Updates the notice for one result.
	 *
	 * @param string $previous The row's status before, or '' for a new row.
	 * @param string $status   Its status now.
	 * @param array  $context  { submission, form, action, email: bool, reason }.
	 *
	 * @return void
	 */
	public static function note( string $previous, string $status, array $context ): void {
		$failed = Epicformbuilder_Services_Action_Log::STATUS_FAILED;

		if ( $failed !== $status && $failed !== $previous ) {
			return; // Nothing the notice counts changed: no write.
		}

		$key   = $context['submission'] . '|' . $context['action'];
		$state = self::state();

		if ( $failed === $status ) {
			unset( $state['rows'][ $key ] );
			$state['rows'][ $key ] = ! empty( $context['email'] ) ? 1 : 0;
			$state['rows']         = array_slice( $state['rows'], -self::MAX_ROWS, null, true );
			$state['latest']       = [
				'submission' => (string) $context['submission'],
				'form'       => (string) $context['form'],
				'action'     => (string) $context['action'],
				'email'      => ! empty( $context['email'] ),
				'reason'     => (string) $context['reason'],
				'utc'        => time(),
			];
		} else {
			if ( ! isset( $state['rows'][ $key ] ) ) {
				return; // Failed before the last dismissal: not counted.
			}

			unset( $state['rows'][ $key ] );

			if ( null !== $state['latest'] && $state['latest']['submission'] . '|' . $state['latest']['action'] === $key ) {
				$state['latest'] = null;
			}
		}

		self::save( $state );
	}

	/**
	 * Drops a deleted entry's failures.
	 *
	 * @param string $uid Submission UID.
	 *
	 * @return void
	 */
	public static function forget_submission( string $uid ): void {
		$state = self::state();
		$rows  = array_filter(
			$state['rows'],
			static fn( $key ) => 0 !== strpos( (string) $key, $uid . '|' ),
			ARRAY_FILTER_USE_KEY
		);

		$latest_gone = null !== $state['latest'] && $state['latest']['submission'] === $uid;

		if ( count( $rows ) === count( $state['rows'] ) && ! $latest_gone ) {
			return;
		}

		$state['rows'] = $rows;

		if ( $latest_gone ) {
			$state['latest'] = null;
		}

		self::save( $state );
	}

	/**
	 * Dismisses the notice: it returns only for failures after this.
	 *
	 * @return void
	 */
	public static function dismiss(): void {
		Epicformbuilder_Owner_Settings::update( self::OPTION, self::EMPTY, true );
	}

	/**
	 * The notice's state.
	 *
	 * @return array{rows: array<string, int>, latest: array|null}
	 */
	public static function state(): array {
		$state = Epicformbuilder_Owner_Settings::get( self::OPTION, [] );
		$state = is_array( $state ) ? $state : [];
		$rows  = [];

		foreach ( (array) ( $state['rows'] ?? [] ) as $key => $email ) {
			$rows[ (string) $key ] = $email ? 1 : 0;
		}

		$latest = $state['latest'] ?? null;

		return [
			'rows'   => $rows,
			'latest' => is_array( $latest ) && isset( $latest['submission'], $latest['action'] )
				? [
					'submission' => (string) $latest['submission'],
					'form'       => (string) ( $latest['form'] ?? '' ),
					'action'     => (string) $latest['action'],
					'email'      => ! empty( $latest['email'] ),
					'reason'     => (string) ( $latest['reason'] ?? '' ),
					'utc'        => (int) ( $latest['utc'] ?? 0 ),
				]
				: null,
		];
	}

	/**
	 * The notice's text.
	 *
	 * @param array $state As state() returns it.
	 *
	 * @return string Empty when nothing is failing.
	 */
	public static function message( array $state ): string {
		$emails = array_sum( $state['rows'] );
		$others = count( $state['rows'] ) - $emails;
		$parts  = [];

		if ( $emails > 0 ) {
			/* translators: %d: number of emails. */
			$parts[] = sprintf( _n( '%d email failed.', '%d emails failed.', $emails, 'epicforms' ), $emails );
		}

		if ( $others > 0 ) {
			/* translators: %d: number of form actions such as webhooks or alerts. */
			$parts[] = sprintf( _n( '%d other form action failed.', '%d other form actions failed.', $others, 'epicforms' ), $others );
		}

		if ( [] === $parts ) {
			return '';
		}

		if ( null !== $state['latest'] && '' !== $state['latest']['reason'] ) {
			/* translators: %s: why the latest one failed. */
			$parts[] = sprintf( __( 'Latest: %s', 'epicforms' ), $state['latest']['reason'] );
		}

		return implode( ' ', $parts );
	}

	/**
	 * `admin_notices` callback: the notice, for site administrators.
	 *
	 * @return void
	 */
	public static function render(): void {
		// The alert is an owner's: none to show for an owner nobody can tell (since 1.6.0).
		if ( ! current_user_can( 'manage_options' ) || ! Epicformbuilder_Owner::known() ) {
			return;
		}

		$state   = self::state();
		$message = self::message( $state );

		if ( '' === $message ) {
			return;
		}

		$link = '';

		if ( null !== $state['latest'] ) {
			$url = admin_url( 'admin.php?page=epicforms' ) . '#/response/' . rawurlencode( $state['latest']['submission'] )
				. ( '' !== $state['latest']['form'] ? '?from=/form/' . rawurlencode( $state['latest']['form'] ) . '/responses' : '' );

			$link = sprintf( ' <a href="%1$s">%2$s</a>', esc_url( $url ), esc_html__( 'View the entry', 'epicforms' ) );
		}

		printf(
			'<div class="notice notice-error is-dismissible" data-epicforms-action-alert="%1$s" data-nonce="%2$s"><p><strong>%3$s</strong> %4$s%5$s</p></div>',
			esc_url( rest_url( 'epicforms/' . Epicformbuilder_REST_Controller::API_VERSION . '/admin/action-failures/dismiss' ) ),
			esc_attr( wp_create_nonce( 'wp_rest' ) ),
			esc_html__( 'Epic Forms:', 'epicforms' ),
			esc_html( $message ),
			$link // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
		);

		// WordPress hides an is-dismissible notice on click; this makes
		// the dismissal stick.
		wp_print_inline_script_tag(
			'document.addEventListener("click",function(e){var b=e.target&&e.target.closest&&e.target.closest("[data-epicforms-action-alert] .notice-dismiss");if(!b)return;var n=b.closest("[data-epicforms-action-alert]");fetch(n.getAttribute("data-epicforms-action-alert"),{method:"POST",credentials:"same-origin",headers:{"X-WP-Nonce":n.getAttribute("data-nonce")}}).catch(function(){});});'
		);
	}

	/**
	 * Stores the state; nothing failing stores the empty state.
	 *
	 * @param array $state As state() returns it.
	 *
	 * @return void
	 */
	private static function save( array $state ): void {
		Epicformbuilder_Owner_Settings::update( self::OPTION, [] === $state['rows'] ? self::EMPTY : $state, true );
	}
}
