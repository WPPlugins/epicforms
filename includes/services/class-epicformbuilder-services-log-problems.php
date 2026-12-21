<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns logged errors into plain-language problem cards.
 *
 * @since 1.7.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Log_Problems {

	/**
	 * The owner setting that holds the problems the owner marked as sorted.
	 *
	 * @since 1.7.0
	 *
	 * @var string
	 */
	public const SETTING_SORTED = 'epicforms_log_sorted';

	/**
	 * Sorted marks older than this many seconds are dropped when writing.
	 *
	 * @since 1.7.0
	 *
	 * @var int
	 */
	private const SORTED_KEEP = 30 * DAY_IN_SECONDS;

	/**
	 * The longest problem key a sorted mark is kept for, in bytes.
	 *
	 * @since 1.7.0
	 *
	 * @var int
	 */
	public const MAX_KEY_BYTES = 200;

	/**
	 * How many sorted marks are kept; the oldest go first.
	 *
	 * @since 1.7.0
	 *
	 * @var int
	 */
	public const MAX_SORTED = 200;

	/**
	 * How many raw log lines a card keeps.
	 *
	 * @since 1.7.0
	 *
	 * @var int
	 */
	private const RAW_LINES = 5;

	/**
	 * Provider reasons that mean the secret key is wrong.
	 *
	 * @since 1.7.0
	 *
	 * @var string[]
	 */
	private const KEY_REASONS = [ 'invalid-input-secret', 'missing-input-secret', 'sitekey-secret-mismatch', 'invalid-keys' ];

	/**
	 * Codes that are a visitor's or a browser tab's doing.
	 *
	 * @since 1.7.0
	 *
	 * @var string[]
	 */
	private const VISITOR_CODES = [
		'epicforms_rate_limited',
		'epicforms_invalid_dates',
		'epicforms_invalid_form',
		'epicforms_too_many_files',
		'epicforms_form_not_found',
		'epicforms_submission_not_found',
		'epicforms_already_spam',
		'epicforms_not_spam',
		'epicforms_invalid_submission_token',
		'epicforms_submission_already_exists',
		'epicforms_file_too_large',
		'epicforms_file_type_not_allowed',
		'epicforms_total_too_large',
		'epicforms_too_many_requests',
		'epicforms_form_unavailable',
		'epicforms_person_email_required',
		'epicforms_busy',
		'epicforms_upload_session',
		'epicforms_field_not_found',
		'epicforms_file_missing',
		'epicforms_file_not_found',
		'epicforms_captcha_not_configured',
		'epicforms_unknown_attested_item',
		'epicforms_owner_unknown',
	];

	/**
	 * Codes of a setting or request the site owner made that was refused,
	 * with the reason shown on the screen at the time.
	 *
	 * @since 1.7.0
	 *
	 * @var string[]
	 */
	private const ADMIN_INPUT_CODES = [
		'epicforms_invalid_slug',
		'epicforms_spam_check_invalid',
		'epicforms_spam_check_keys_rejected',
		'epicforms_alert_settings',
		'epicforms_alert_unknown',
		'epicforms_form_not_publishable',
		'epicforms_form_not_creatable',
		'epicforms_ai_bad_request',
		'epicforms_ai_too_large',
		'epicforms_resend_spam',
		'epicforms_resend_form_deleted',
		'epicforms_resend_removed',
		'epicforms_resend_inactive',
		'epicforms_resend_unsupported',
		'epicforms_spam_paid',
		'epicforms_page_not_found',
		'epicforms_export_not_found',
		'epicforms_invalid_request',
	];

	/**
	 * Core's entries, then the add-ons', then the generic HTTP fallback.
	 *
	 * Entries with an invalid shape are dropped.
	 *
	 * @since 1.7.0
	 *
	 * @return array<int, array>
	 */
	public static function catalogue(): array {
		$settings = [
			'label' => __( 'Open Spam protection', 'epicforms' ),
			'route' => '/settings',
		];

		$by_code = static function ( $codes ): callable {
			$codes = (array) $codes;

			return static function ( array $entry ) use ( $codes ): ?string {
				return in_array( $entry['code'], $codes, true ) ? '' : null;
			};
		};

		$first = [
			[
				'id'     => 'spam_check_key',
				'match'  => static function ( array $entry ): ?string {
					$reason = $entry['context']['reason'] ?? null;

					return 'epicforms_spam_check_unavailable' === $entry['code'] && is_string( $reason ) && in_array( $reason, self::KEY_REASONS, true ) ? '' : null;
				},
				'title'  => __( 'The spam check couldn’t run', 'epicforms' ),
				'why'    => __( '{provider} said your secret key is wrong, so entries went to your inbox without a spam check.', 'epicforms' ),
				'fix'    => __( 'Paste the secret key from your {provider} account again.', 'epicforms' ),
				'action' => $settings,
			],
			[
				'id'     => 'spam_check_unavailable',
				'match'  => static function ( array $entry ): ?string {
					return 'epicforms_spam_check_unavailable' === $entry['code'] ? '' : null;
				},
				'title'  => __( 'The spam check didn’t answer', 'epicforms' ),
				'why'    => __( '{provider} couldn’t be reached, so some entries went to your inbox without a spam check.', 'epicforms' ),
				'fix'    => __( 'Usually this fixes itself. If it keeps happening, check your keys in Spam protection.', 'epicforms' ),
				'action' => $settings,
			],
			[
				'id'    => 'email_not_sent',
				'match' => $by_code( 'epicforms_email_not_sent' ),
				'title' => __( 'A form email wasn’t sent', 'epicforms' ),
				'why'   => __( 'WordPress couldn’t send one of your form’s emails. The entry itself was saved.', 'epicforms' ),
				'fix'   => __( 'Check that your site can send email, for example with an SMTP plugin.', 'epicforms' ),
			],
			[
				'id'    => 'file_storage',
				'match' => $by_code( [ 'epicforms_file_storage_failed', 'epicforms_file_storage_unavailable' ] ),
				'title' => __( 'An uploaded file couldn’t be stored or removed', 'epicforms' ),
				'why'   => __( 'Epic Forms couldn’t save or delete a file a visitor uploaded.', 'epicforms' ),
				'fix'   => __( 'If visitors report upload problems, download the logs for support.', 'epicforms' ),
			],
			[
				'id'    => 'captcha_verify',
				'match' => $by_code( 'epicforms_captcha_verify_failed' ),
				'title' => __( 'A spam check result couldn’t be saved', 'epicforms' ),
				'why'   => __( 'Epic Forms couldn’t save a visitor’s spam check result, so their entry may have gone to the spam folder. The error was: {message}', 'epicforms' ),
				'fix'   => __( 'Look in the spam folder for real entries. If it keeps happening, download the logs and send them to support.', 'epicforms' ),
			],
			[
				'id'    => 'submission_addon',
				'match' => $by_code( 'epicforms_submission_addon_failed' ),
				'title' => __( 'An add-on failed after an entry was saved', 'epicforms' ),
				'why'   => __( 'The entry was saved, but an add-on that runs after new entries stopped with an error: {message}', 'epicforms' ),
				'fix'   => __( 'Make sure your add-ons are up to date. If it keeps happening, download the logs and send them to support.', 'epicforms' ),
			],
			[
				'id'    => 'spam_addon',
				'match' => $by_code( 'epicforms_spam_addon_failed' ),
				'title' => __( 'An add-on failed while handling the spam folder', 'epicforms' ),
				'why'   => __( 'Entries were moved or deleted as asked, but an add-on that runs then stopped with an error: {message}', 'epicforms' ),
				'fix'   => __( 'Make sure your add-ons are up to date. If it keeps happening, download the logs and send them to support.', 'epicforms' ),
			],
			[
				'id'    => 'ai_provider',
				'match' => $by_code( 'epicforms_ai_provider_error' ),
				'title' => __( 'The AI assistant couldn’t answer', 'epicforms' ),
				'why'   => __( 'The AI service your site uses returned an error: {message}', 'epicforms' ),
				'fix'   => __( 'Check the AI settings in WordPress, then try again.', 'epicforms' ),
			],
			[
				'id'    => 'visitor',
				'match' => $by_code( self::VISITOR_CODES ),
				'quiet' => true,
				'title' => __( 'A visitor or a browser tab sent something Epic Forms refused', 'epicforms' ),
				'why'   => '',
				'fix'   => '',
			],
			[
				'id'    => 'admin_input',
				'match' => $by_code( self::ADMIN_INPUT_CODES ),
				'quiet' => true,
				'title' => __( 'Something you entered was refused, and the screen said why', 'epicforms' ),
				'why'   => '',
				'fix'   => '',
			],
		];

		$http = [
			'id'    => 'http',
			'match' => static function ( array $entry ): ?string {
				if ( ! in_array( $entry['code'], [ 'epicforms_http_failed', 'epicforms_http_status' ], true ) ) {
					return null;
				}

				$host = $entry['context']['host'] ?? '';

				return is_string( $host ) ? $host : '';
			},
			'title' => __( 'Epic Forms couldn’t reach {host}', 'epicforms' ),
			'why'   => __( 'A request to {host} failed: {message}', 'epicforms' ),
			'fix'   => __( 'Usually this fixes itself. If it keeps happening, download the logs for support.', 'epicforms' ),
		];

		/**
		 * Adds problem cards to the Logs page. See docs/hooks.md.
		 *
		 * @since 1.7.0
		 *
		 * @param array $entries Core's specific entries.
		 */
		$added = apply_filters( 'epicforms_log_problems', $first );

		return array_merge( array_values( array_filter( is_array( $added ) ? $added : $first, [ self::class, 'valid' ] ) ), [ $http ] );
	}

	/**
	 * Whether a catalogue entry has a usable shape.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $item The entry.
	 *
	 * @return bool
	 */
	private static function valid( $item ): bool {
		if ( ! is_array( $item ) || ! isset( $item['id'], $item['title'], $item['match'] ) ) {
			return false;
		}

		foreach ( [ 'why', 'fix' ] as $text ) {
			if ( isset( $item[ $text ] ) && ! is_string( $item[ $text ] ) ) {
				return false;
			}
		}

		$action = $item['action'] ?? null;
		if ( null !== $action && ! ( is_array( $action ) && isset( $action['label'], $action['route'] ) && is_string( $action['label'] ) && is_string( $action['route'] ) ) ) {
			return false;
		}

		return is_string( $item['id'] ) && '' !== trim( $item['id'] )
			&& is_string( $item['title'] ) && '' !== trim( $item['title'] )
			&& is_callable( $item['match'] );
	}

	/**
	 * Groups ERROR entries into problem cards and counts the quiet ones.
	 *
	 * @since 1.7.0
	 *
	 * @param array $entries Log reader entries.
	 * @param array $sorted  Problem key => time it was marked sorted.
	 *
	 * @return array{problems: array, quiet: array}
	 */
	public static function report( array $entries, array $sorted ): array {
		$catalogue = self::catalogue();
		$groups    = [];

		foreach ( $entries as $entry ) {
			if ( ! is_array( $entry ) || 'error' !== ( $entry['level'] ?? '' ) ) {
				continue;
			}

			$entry['code']    = isset( $entry['code'] ) && is_string( $entry['code'] ) ? $entry['code'] : null;
			$entry['message'] = (string) ( $entry['message'] ?? '' );
			$entry['context'] = is_array( $entry['context'] ?? null ) ? $entry['context'] : [];
			$entry['time']    = (int) ( $entry['time'] ?? 0 );

			$matched = null;
			$key     = null;

			foreach ( $catalogue as $item ) {
				try {
					$discriminator = call_user_func( $item['match'], $entry );
				} catch ( Throwable $e ) {
					continue;
				}

				// Only a string (or an int) is a match; null, false or anything else is not.
				if ( is_string( $discriminator ) || is_int( $discriminator ) ) {
					$discriminator = (string) $discriminator;
					$matched       = $item;
					$key           = '' === $discriminator ? $item['id'] : $item['id'] . ':' . $discriminator;
					break;
				}
			}

			if ( null === $key ) {
				$key = 'unrecognised:' . md5( (string) $entry['code'] . '|' . self::first_line( $entry['message'] ) );
			}

			// A problem marked as sorted counts again only from what happened after the mark.
			$quiet = null !== $matched && ! empty( $matched['quiet'] );
			if ( ! $quiet && isset( $sorted[ $key ] ) && $entry['time'] <= (int) $sorted[ $key ] ) {
				continue;
			}

			if ( ! isset( $groups[ $key ] ) ) {
				$groups[ $key ] = [
					'item'  => $matched,
					'count' => 0,
					'last'  => 0,
					'entry' => $entry,
					'raw'   => [],
				];
			}

			++$groups[ $key ]['count'];
			$groups[ $key ]['raw'][] = (string) ( $entry['raw'] ?? '' );
			$groups[ $key ]['raw']   = array_slice( $groups[ $key ]['raw'], -self::RAW_LINES );

			if ( $entry['time'] >= $groups[ $key ]['last'] ) {
				$groups[ $key ]['last']  = $entry['time'];
				$groups[ $key ]['entry'] = $entry;
			}
		}

		$problems = [];
		$quiet    = [];

		foreach ( $groups as $key => $group ) {
			$item  = $group['item'];
			$entry = $group['entry'];

			if ( null !== $item && ! empty( $item['quiet'] ) ) {
				$quiet[] = [
					'title' => self::fill( (string) $item['title'], $entry ),
					'count' => $group['count'],
				];
				continue;
			}

			$problems[] = null === $item ? self::unrecognised_card( $key, $group ) : self::card( $key, $item, $group );
		}

		// Newest first; the key breaks a tie, as usort() isn't stable before PHP 8.
		usort(
			$problems,
			static fn( array $a, array $b ): int => [ $b['last'], $a['key'] ] <=> [ $a['last'], $b['key'] ]
		);

		return [
			'problems' => $problems,
			'quiet'    => $quiet,
		];
	}

	/**
	 * The report for the current owner over the last seven days.
	 *
	 * @since 1.7.0
	 *
	 * @param int $now Unix time to count back from; 0 means now.
	 *
	 * @return array{problems: array, quiet: array, debugUntil: int, since: int}
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function for_owner( int $now = 0 ): array {
		$now      = $now > 0 ? $now : time();
		$since    = $now - 7 * DAY_IN_SECONDS;
		$settings = Epicformbuilder_Owner_Settings::get( 'epicforms_settings', [] );
		$settings = is_array( $settings ) ? $settings : [];

		$report = self::report( Epicformbuilder_Services_Log_Reader::entries( Epicformbuilder_Services_Logger::directory(), $since, Epicformbuilder_Services_Logger::LEVEL_ERROR ), self::sorted() );

		return [
			'problems'   => $report['problems'],
			'quiet'      => $report['quiet'],
			'debugUntil' => (int) ( $settings[ Epicformbuilder_Services_Settings::SETTING_DEBUG_LOGGING_UNTIL ] ?? 0 ),
			'since'      => $since,
		];
	}

	/**
	 * The current owner's sorted marks.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, int> Problem key => time of its newest sorted entry.
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function sorted(): array {
		$stored = Epicformbuilder_Owner_Settings::get( self::SETTING_SORTED, [] );
		$out    = [];

		foreach ( is_array( $stored ) ? $stored : [] as $key => $last ) {
			if ( is_string( $key ) && is_numeric( $last ) ) {
				$out[ $key ] = (int) $last;
			}
		}

		return $out;
	}

	/**
	 * Marks a problem as sorted up to its newest entry. A time in the
	 * future counts as now (it would hide the problem for good), and an
	 * empty key or one over MAX_KEY_BYTES is ignored. Marks older than 30
	 * days are dropped, and only the newest MAX_SORTED are kept, so the
	 * setting stays small.
	 *
	 * @since 1.7.0
	 *
	 * @param string $key  The problem key.
	 * @param int    $last Time of the newest entry seen.
	 *
	 * @return void
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	public static function mark_sorted( string $key, int $last ): void {
		if ( '' === $key || strlen( $key ) > self::MAX_KEY_BYTES ) {
			return;
		}

		$now            = time();
		$sorted         = self::sorted();
		$sorted[ $key ] = max( min( $last, $now ), $sorted[ $key ] ?? 0 );
		$limit          = $now - self::SORTED_KEEP;

		foreach ( $sorted as $name => $time ) {
			if ( $time < $limit ) {
				unset( $sorted[ $name ] );
			}
		}

		if ( count( $sorted ) > self::MAX_SORTED ) {
			// Newest first, the key breaking a tie, then keep the first MAX_SORTED.
			uksort(
				$sorted,
				static fn( $a, $b ): int => [ $sorted[ $b ], (string) $a ] <=> [ $sorted[ $a ], (string) $b ]
			);
			$sorted = array_slice( $sorted, 0, self::MAX_SORTED, true );
		}

		Epicformbuilder_Owner_Settings::update( self::SETTING_SORTED, $sorted, false );
	}

	/**
	 * A card for a catalogue entry.
	 *
	 * @since 1.7.0
	 *
	 * @param string $key   The problem key.
	 * @param array  $item  The catalogue entry.
	 * @param array  $group The grouped entries.
	 *
	 * @return array
	 */
	private static function card( string $key, array $item, array $group ): array {
		$action = null;

		if ( isset( $item['action']['label'], $item['action']['route'] ) && is_string( $item['action']['label'] ) && is_string( $item['action']['route'] ) ) {
			$action = [
				'label' => $item['action']['label'],
				'route' => self::fill( $item['action']['route'], $group['entry'], false ),
			];
		}

		return [
			'key'          => $key,
			'title'        => self::fill( (string) $item['title'], $group['entry'] ),
			'why'          => self::fill( (string) ( $item['why'] ?? '' ), $group['entry'] ),
			'fix'          => self::fill( (string) ( $item['fix'] ?? '' ), $group['entry'] ),
			'action'       => $action,
			'count'        => $group['count'],
			'last'         => $group['last'],
			'unrecognised' => false,
			'raw'          => $group['raw'],
		];
	}

	/**
	 * The card for an error Epic Forms has no explanation for.
	 *
	 * @since 1.7.0
	 *
	 * @param string $key   The problem key.
	 * @param array  $group The grouped entries.
	 *
	 * @return array
	 */
	private static function unrecognised_card( string $key, array $group ): array {
		return [
			'key'          => $key,
			'title'        => __( 'Something went wrong that Epic Forms can’t explain', 'epicforms' ),
			/* translators: %s: the first line of the logged message. */
			'why'          => sprintf( __( 'Epic Forms recorded an error it doesn’t have a plain explanation for: “%s”', 'epicforms' ), esc_html( self::first_line( $group['entry']['message'] ) ) ),
			'fix'          => __( 'If your forms seem fine, you can ignore it. If something isn’t working, download the logs and send them to support.', 'epicforms' ),
			'action'       => null,
			'count'        => $group['count'],
			'last'         => $group['last'],
			'unrecognised' => true,
			'raw'          => $group['raw'],
		];
	}

	/**
	 * Fills {name} placeholders from an entry. A missing value is empty.
	 *
	 * @since 1.7.0
	 *
	 * @param string $text   The text.
	 * @param array  $entry  The newest matching entry.
	 * @param bool   $escape True to escape for HTML, false to rawurlencode.
	 *
	 * @return string
	 */
	private static function fill( string $text, array $entry, bool $escape = true ): string {
		return (string) preg_replace_callback(
			'/\{([A-Za-z0-9_]+)\}/',
			static function ( array $m ) use ( $entry, $escape ): string {
				if ( 'message' === $m[1] ) {
					$value = self::first_line( (string) $entry['message'] );
				} else {
					$raw   = $entry['context'][ $m[1] ] ?? '';
					$value = is_scalar( $raw ) ? (string) $raw : '';
				}

				return $escape ? esc_html( $value ) : rawurlencode( $value );
			},
			$text
		);
	}

	/**
	 * The text before the first line break.
	 *
	 * @since 1.7.0
	 *
	 * @param string $message A logged message.
	 *
	 * @return string
	 */
	private static function first_line( string $message ): string {
		$pos = strpos( $message, "\n" );

		return false === $pos ? $message : substr( $message, 0, $pos );
	}
}
