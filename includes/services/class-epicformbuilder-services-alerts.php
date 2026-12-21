<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-alert-telegram.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-alert-slack.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-alert-discord.php';
require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-field.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/class-epicformbuilder-services-text-tags.php';
require_once __DIR__ . '/class-epicformbuilder-services-action-log.php';

/**
 * Instant submission alerts: a short message in Telegram, Slack or Discord
 * when a new entry arrives.
 *
 * The site owner brings their own bot token (Telegram) or incoming webhook
 * link (Slack, Discord); nothing runs on our side. Each alert action of a
 * form posts once per new entry, on `epicforms_submission_after_create`,
 * so suspected spam never sends one (Not spam does, later). Conditions
 * (`epicforms_action_applies`) apply, and each result goes into the entry's
 * status list through `epicforms_action_result`, with Resend.
 *
 * The message holds the form's title, the answers the owner picked with
 * `#tags` in the message template (by default the first few answers), and
 * a link to the entry in WordPress admin. Each provider's formatting is
 * respected: answers are escaped for Telegram's HTML, Slack's mrkdwn and
 * Discord's markdown, and Discord never pings anyone.
 *
 * Secrets: the token and the webhook links never reach the public form,
 * are never logged, and are cut out of every failure reason. Only the
 * providers' own hosts are called (the links are checked strictly), with
 * wp_safe_remote_post(), no redirects and a short timeout. Alerts are sent
 * one after the other while the submission request finishes, so a slow
 * provider delays the visitor's success message by at most the timeout per
 * alert; a failure never reaches the visitor.
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Alerts {

	/**
	 * Seconds to wait for a provider.
	 *
	 * @var int
	 */
	public const TIMEOUT = 5;

	/**
	 * Answers in a message with an empty template.
	 *
	 * @var int
	 */
	public const DEFAULT_ANSWERS = 5;

	/**
	 * Longest answer in a message, in characters.
	 *
	 * @var int
	 */
	public const ANSWER_MAX = 500;

	/**
	 * Longest message template, in characters.
	 *
	 * @var int
	 */
	public const TEMPLATE_MAX = 2000;

	/**
	 * Transient caching which providers some published form uses (scoped by
	 * Epicformbuilder_Owner::key()).
	 *
	 * @var string
	 */
	public const PROVIDERS_TRANSIENT = 'epicforms_alert_providers';

	/**
	 * A Telegram bot token: the bot's id, a colon, and its secret.
	 *
	 * @var string
	 */
	public const TELEGRAM_TOKEN = '~^\d{3,20}:[A-Za-z0-9_-]{30,64}$~';

	/**
	 * A Telegram chat: a numeric id (groups and channels are negative) or a
	 * public channel's @username.
	 *
	 * @var string
	 */
	public const TELEGRAM_CHAT = '~^(?:-?\d{1,20}|@[A-Za-z][A-Za-z0-9_]{3,31})$~';

	/**
	 * A Slack incoming webhook link.
	 *
	 * @var string
	 */
	public const SLACK_URL = '~^https://hooks\.slack\.com/services/[A-Za-z0-9]+/[A-Za-z0-9]+/[A-Za-z0-9]+$~';

	/**
	 * A Discord webhook link, on discord.com or the older discordapp.com.
	 *
	 * @var string
	 */
	public const DISCORD_URL = '~^https://(?:discord|discordapp)\.com/api/(?:v\d{1,2}/)?webhooks/\d{5,30}/[A-Za-z0-9_-]{20,128}$~';

	/**
	 * Each provider: component, model, name and longest message.
	 *
	 * @var array<string, array{component: string, model: string, name: string}>
	 */
	private const PROVIDERS = [
		Epicformbuilder_Models_Form_Json_Action_Alert_Telegram::PROVIDER => [
			'component' => Epicformbuilder_Models_Form_Json_Action::TYPE_TELEGRAM,
			'model'     => Epicformbuilder_Models_Form_Json_Action_Alert_Telegram::class,
			'name'      => 'Telegram',
		],
		Epicformbuilder_Models_Form_Json_Action_Alert_Slack::PROVIDER    => [
			'component' => Epicformbuilder_Models_Form_Json_Action::TYPE_SLACK,
			'model'     => Epicformbuilder_Models_Form_Json_Action_Alert_Slack::class,
			'name'      => 'Slack',
		],
		Epicformbuilder_Models_Form_Json_Action_Alert_Discord::PROVIDER  => [
			'component' => Epicformbuilder_Models_Form_Json_Action::TYPE_DISCORD,
			'model'     => Epicformbuilder_Models_Form_Json_Action_Alert_Discord::class,
			'name'      => 'Discord',
		],
	];

	/**
	 * Provider slugs, in the order the editor offers them.
	 *
	 * @return string[]
	 */
	public static function providers(): array {
		return array_keys( self::PROVIDERS );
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
	 * A provider's name, e.g. "Telegram".
	 *
	 * @param string $provider Provider slug.
	 *
	 * @return string
	 */
	public static function name( string $provider ): string {
		return self::PROVIDERS[ $provider ]['name'] ?? $provider;
	}

	/**
	 * Whether a hydrated action is one of core's alerts.
	 *
	 * @param mixed $action The form action.
	 *
	 * @return bool
	 */
	public static function is_alert( $action ): bool {
		return $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert && isset( self::PROVIDERS[ $action::PROVIDER ] );
	}

	/**
	 * Sends every active alert of the form for a new submission, one after
	 * the other, recording each result (a condition that skips one is
	 * recorded as such).
	 *
	 * @param Epicformbuilder_Models_Submission $submission The stored submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 *
	 * @return void
	 */
	public static function process( $submission, $form ): void {
		foreach ( (array) ( $form->json->actions ?? [] ) as $action ) {
			if ( self::is_alert( $action ) && $action->active ) {
				Epicformbuilder_Services_Action_Log::run( $action, $submission, $form, [ self::class, 'send_action' ] );
			}
		}
	}

	/**
	 * The status list channels of the alerts: component => the function
	 * that sends one now (new entries, Not spam and Resend).
	 *
	 * @return array<string, callable>
	 */
	public static function channels(): array {
		return array_fill_keys( array_keys( self::components() ), [ self::class, 'send_action' ] );
	}

	/**
	 * Sends one alert for a submission now, and reports the result through
	 * `epicforms_action_result`.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Alert $action     The alert.
	 * @param Epicformbuilder_Models_Submission             $submission The stored submission.
	 * @param Epicformbuilder_Models_Form                   $form       The form whose settings apply.
	 *
	 * @return bool Whether the provider accepted it.
	 */
	public static function send_action( $action, $submission, $form ): bool {
		$result = self::is_alert( $action )
			? self::deliver( $action, self::compose( $action, $submission, $form ) )
			: __( 'This isn’t an alert Epic Forms can send.', 'epicforms' );

		$sent = true === $result;

		/** This action is documented in docs/hooks.md ("Email status and the action log"). */
		do_action(
			'epicforms_action_result',
			$submission,
			$action,
			$sent ? Epicformbuilder_Services_Action_Log::STATUS_SENT : Epicformbuilder_Services_Action_Log::STATUS_FAILED,
			$sent ? '' : (string) $result
		);

		return $sent;
	}

	/**
	 * Sends a test message with settings from the form editor, which need
	 * not be published yet.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Alert $action     The alert, built from the editor's values.
	 * @param string                                        $form_title The form's title in the editor.
	 *
	 * @return true|string True, or why it wasn't sent (no secrets).
	 */
	public static function test( Epicformbuilder_Models_Form_Json_Action_Alert $action, string $form_title ) {
		$form_title = self::text( $form_title, 200 );

		return self::deliver(
			$action,
			[
				'title' => __( 'Test message from Epic Forms', 'epicforms' ),
				'body'  => '' !== $form_title
					/* translators: %s: the form's title. */
					? sprintf( __( 'Alerts for new entries of “%s” will arrive here.', 'epicforms' ), $form_title )
					: __( 'Alerts for new entries of your form will arrive here.', 'epicforms' ),
				'link'  => '',
			]
		);
	}

	/**
	 * An alert built from the editor's values (component, label and its
	 * provider's settings), or null for a component that isn't an alert.
	 *
	 * @param string $component Component name.
	 * @param array  $settings  The editor's values: `botToken`, `chatId`, `webhookUrl`.
	 *
	 * @return Epicformbuilder_Models_Form_Json_Action_Alert|null
	 */
	public static function from_settings( string $component, array $settings ): ?Epicformbuilder_Models_Form_Json_Action_Alert {
		$provider = self::components()[ $component ] ?? null;

		if ( null === $provider ) {
			return null;
		}

		$class             = self::PROVIDERS[ $provider ]['model'];
		$action            = new $class();
		$action->id        = 'test';
		$action->component = $component;
		$action->label     = self::name( $provider );

		$text = static fn( string $key ): string => is_string( $settings[ $key ] ?? null ) ? mb_substr( trim( $settings[ $key ] ), 0, 512 ) : '';

		if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert_Telegram ) {
			$action->bot_token = $text( 'botToken' );
			$action->chat_id   = $text( 'chatId' );
		} else {
			$action->webhook_url = $text( 'webhookUrl' );
		}

		return $action;
	}

	/**
	 * Why an alert's settings can't work, or null when they look right.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Alert $action The alert.
	 *
	 * @return string|null
	 */
	public static function problem( Epicformbuilder_Models_Form_Json_Action_Alert $action ): ?string {
		if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert_Telegram ) {
			$token = trim( $action->bot_token );
			$chat  = trim( $action->chat_id );

			if ( '' === $token ) {
				return __( 'The Telegram alert has no bot token. Add it in the form’s settings and publish the form.', 'epicforms' );
			}

			if ( 1 !== preg_match( self::TELEGRAM_TOKEN, $token ) ) {
				return __( 'The Telegram bot token doesn’t look right. Copy it again from @BotFather, then publish the form.', 'epicforms' );
			}

			if ( '' === $chat ) {
				return __( 'The Telegram alert has no chat ID. Add it in the form’s settings and publish the form.', 'epicforms' );
			}

			if ( 1 !== preg_match( self::TELEGRAM_CHAT, $chat ) ) {
				return __( 'The Telegram chat ID doesn’t look right. It is a number such as -1001234567890, or a public channel’s @username.', 'epicforms' );
			}

			return null;
		}

		$url = trim( (string) ( $action->webhook_url ?? '' ) );

		if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert_Slack ) {
			if ( '' === $url ) {
				return __( 'The Slack alert has no webhook link. Add it in the form’s settings and publish the form.', 'epicforms' );
			}

			return 1 === preg_match( self::SLACK_URL, $url ) ? null : __( 'The Slack webhook link isn’t one Slack gives out. It starts with https://hooks.slack.com/services/.', 'epicforms' );
		}

		if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert_Discord ) {
			if ( '' === $url ) {
				return __( 'The Discord alert has no webhook link. Add it in the form’s settings and publish the form.', 'epicforms' );
			}

			return 1 === preg_match( self::DISCORD_URL, $url ) ? null : __( 'The Discord webhook link isn’t one Discord gives out. It starts with https://discord.com/api/webhooks/.', 'epicforms' );
		}

		return __( 'This isn’t an alert Epic Forms can send.', 'epicforms' );
	}

	/**
	 * Posts one message to the alert's provider.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Alert $action  The alert.
	 * @param array                                         $message { title, body, link }, plain text.
	 *
	 * @return true|string True when the provider accepted it, or why not (no secrets).
	 */
	public static function deliver( Epicformbuilder_Models_Form_Json_Action_Alert $action, array $message ) {
		$problem = self::problem( $action );

		if ( null !== $problem ) {
			return $problem;
		}

		$request  = self::request( $action, $message );
		$response = wp_safe_remote_post(
			$request['url'],
			Epicformbuilder_Services_Http::args(
				[
					'timeout'     => self::TIMEOUT,
					'redirection' => 0,
					'headers'     => [ 'Content-Type' => 'application/json; charset=utf-8' ],
					'body'        => wp_json_encode( $request['payload'] ),
					'data_format' => 'body',
				],
				[ $request['url'] ]
			)
		);

		if ( self::accepted( $action, $response ) ) {
			return true;
		}

		return self::hide_secrets( $action, self::failure( $action, $response ) );
	}

	/**
	 * The URL and JSON payload for one message.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Alert $action  The alert (settings already checked).
	 * @param array                                         $message { title, body, link }, plain text.
	 *
	 * @return array{url: string, payload: array}
	 */
	public static function request( Epicformbuilder_Models_Form_Json_Action_Alert $action, array $message ): array {
		$title = (string) ( $message['title'] ?? '' );
		$body  = (string) ( $message['body'] ?? '' );
		$link  = (string) ( $message['link'] ?? '' );
		$open  = __( 'Open the entry:', 'epicforms' );

		if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert_Telegram ) {
			// HTML parse mode: only <, > and & need escaping. 4096 characters at most.
			$esc  = static fn( string $text ): string => htmlspecialchars( $text, ENT_NOQUOTES, 'UTF-8' );
			$text = '<b>' . $esc( self::cut( $title, 200 ) ) . '</b>'
				. ( '' !== $body ? "\n\n" . $esc( self::cut( $body, 3500 ) ) : '' )
				. ( '' !== $link ? "\n\n" . $esc( $open . ' ' . $link ) : '' );

			return [
				'url'     => 'https://api.telegram.org/bot' . trim( $action->bot_token ) . '/sendMessage',
				'payload' => [
					'chat_id'              => trim( $action->chat_id ),
					'text'                 => $text,
					'parse_mode'           => 'HTML',
					'link_preview_options' => [ 'is_disabled' => true ],
				],
			];
		}

		if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert_Slack ) {
			$title = trim( self::slack_escape( self::cut( $title, 200 ) ) );
			$text  = ( '' !== $title ? '*' . $title . '*' : '' )
				. ( '' !== $body ? "\n\n" . self::slack_escape( self::cut( $body, 3000 ) ) : '' )
				. ( '' !== $link ? "\n\n" . self::slack_escape( $open ) . ' <' . $link . '>' : '' );

			return [
				'url'     => trim( $action->webhook_url ),
				'payload' => [
					'text'         => $text,
					'unfurl_links' => false,
					'unfurl_media' => false,
				],
			];
		}

		// Discord: 2000 characters at most, escapes included.
		$head = '**' . self::discord_escape( self::cut( $title, 200 ) ) . '**';
		$tail = '' !== $link ? "\n\n" . self::discord_escape( $open ) . ' ' . $link : '';
		$room = 2000 - mb_strlen( $head . $tail ) - 2;
		$text = $head . ( '' !== $body && $room > 1 ? "\n\n" . self::cut( self::discord_escape( $body ), $room ) : '' ) . $tail;

		return [
			'url'     => trim( (string) $action->webhook_url ),
			'payload' => [
				'content'          => $text,
				// Nobody is pinged, whatever an answer says (@everyone, <@id>).
				'allowed_mentions' => [ 'parse' => [] ],
				// SUPPRESS_EMBEDS: links in answers don't unfold into previews.
				'flags'            => 4,
			],
		];
	}

	/**
	 * The message for a new entry: { title, body, link }, plain text.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Alert $action     The alert.
	 * @param Epicformbuilder_Models_Submission             $submission The stored submission.
	 * @param Epicformbuilder_Models_Form                   $form       The form.
	 *
	 * @return array{title: string, body: string, link: string}
	 */
	public static function compose( Epicformbuilder_Models_Form_Json_Action_Alert $action, $submission, $form ): array {
		$title = self::text( (string) ( $form->json->title ?? '' ), 200 );
		$link  = admin_url( 'admin.php?page=epicforms' ) . '#/response/' . rawurlencode( (string) $submission->uid )
			. '?from=/form/' . rawurlencode( (string) $submission->form_uid ) . '/responses';

		return [
			/* translators: %s: the form's title. */
			'title' => '' !== $title ? sprintf( __( 'New entry: %s', 'epicforms' ), $title ) : __( 'New form entry', 'epicforms' ),
			'body'  => self::body( $action->message, $submission, $form ),
			'link'  => $link,
		];
	}

	/**
	 * The message body: the template with each `#tag` replaced by its
	 * answer (and `#submission` by every answer), or, with no template, the
	 * first few answers.
	 *
	 * @param string                            $template   The alert's message template.
	 * @param Epicformbuilder_Models_Submission $submission The stored submission.
	 * @param Epicformbuilder_Models_Form       $form       The form.
	 *
	 * @return string Plain text.
	 */
	private static function body( string $template, $submission, $form ): string {
		$answers  = Epicformbuilder_Services_Text_Tags::answers( $submission, $form );
		$template = trim( self::plain_text( mb_substr( $template, 0, self::TEMPLATE_MAX ) ) );

		if ( '' === $template ) {
			$given = Epicformbuilder_Services_Text_Tags::given( $answers );

			if ( [] === $given ) {
				return __( 'No answers were given.', 'epicforms' );
			}

			$lines = array_map( [ Epicformbuilder_Services_Text_Tags::class, 'line' ], array_slice( $given, 0, self::DEFAULT_ANSWERS ) );
			$more  = count( $given ) - self::DEFAULT_ANSWERS;

			if ( $more > 0 ) {
				/* translators: %d: number of answers not shown. */
				$lines[] = sprintf( _n( '…and %d more answer', '…and %d more answers', $more, 'epicforms' ), $more );
			}

			return implode( "\n", $lines );
		}

		return Epicformbuilder_Services_Text_Tags::fill( $template, $submission, $form, $answers );
	}

	/**
	 * Plain text (a title, a label) on one line, cut to a length.
	 *
	 * @param string $text Text.
	 * @param int    $max  Longest result.
	 *
	 * @return string
	 */
	private static function text( string $text, int $max ): string {
		return Epicformbuilder_Services_Text_Tags::text( $text, $max );
	}

	/**
	 * Text without control characters (see Epicformbuilder_Services_Text_Tags::plain_text()).
	 *
	 * @param string $text Text.
	 *
	 * @return string
	 */
	private static function plain_text( string $text ): string {
		return Epicformbuilder_Services_Text_Tags::plain_text( $text );
	}

	/**
	 * Text cut to a length, with an ellipsis when cut.
	 *
	 * @param string $text Text.
	 * @param int    $max  Longest result, ellipsis included.
	 *
	 * @return string
	 */
	private static function cut( string $text, int $max ): string {
		return Epicformbuilder_Services_Text_Tags::cut( $text, $max );
	}

	/**
	 * Text for Slack's mrkdwn: &, < and > are its control characters
	 * (a `<!channel>` or a `<link|label>` can't be slipped in).
	 *
	 * @param string $text Plain text.
	 *
	 * @return string
	 */
	public static function slack_escape( string $text ): string {
		return strtr(
			$text,
			[
				'&' => '&amp;',
				'<' => '&lt;',
				'>' => '&gt;',
			]
		);
	}

	/**
	 * Text for Discord's markdown: every markdown character escaped, so an
	 * answer shows as typed (no headings, quotes, spoilers or masked links).
	 *
	 * @param string $text Plain text.
	 *
	 * @return string
	 */
	public static function discord_escape( string $text ): string {
		return (string) preg_replace( '/([\\\\*_~`|<>#\-\[\]()])/', '\\\\$1', $text );
	}

	/**
	 * Whether the provider accepted the message.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Alert $action   The alert.
	 * @param array|WP_Error                                $response The HTTP response.
	 *
	 * @return bool
	 */
	private static function accepted( Epicformbuilder_Models_Form_Json_Action_Alert $action, $response ): bool {
		if ( is_wp_error( $response ) ) {
			return false;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert_Telegram ) {
			$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

			return 200 === $code && is_array( $body ) && true === ( $body['ok'] ?? null );
		}

		return $code >= 200 && $code < 300;
	}

	/**
	 * Why the provider didn't take the message, in plain language.
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Alert $action   The alert.
	 * @param array|WP_Error                                $response The HTTP response.
	 *
	 * @return string May still hold a secret: hide_secrets() runs next.
	 */
	private static function failure( Epicformbuilder_Models_Form_Json_Action_Alert $action, $response ): string {
		$name = self::name( $action::PROVIDER );

		if ( is_wp_error( $response ) ) {
			/* translators: 1: Telegram, Slack or Discord. 2: the network error. */
			return sprintf( __( 'Couldn’t reach %1$s: %2$s', 'epicforms' ), $name, $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = (string) wp_remote_retrieve_body( $response );
		$json = json_decode( $raw, true );

		if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert_Telegram ) {
			$said = is_array( $json ) ? (string) ( $json['description'] ?? '' ) : '';

			if ( 401 === $code || 404 === $code ) {
				return __( 'Telegram doesn’t accept the bot token. Copy it again from @BotFather and publish the form.', 'epicforms' );
			}

			if ( 400 === $code && false !== stripos( $said, 'chat not found' ) ) {
				return __( 'Telegram can’t find the chat. Check the chat ID, and that the bot has been added to the group or channel.', 'epicforms' );
			}

			if ( 403 === $code ) {
				/* translators: %s: Telegram's own explanation. */
				return sprintf( __( 'Telegram won’t let the bot post in that chat (%s). Add the bot to the group or channel, or send the bot a message first.', 'epicforms' ), self::cut( $said, 100 ) );
			}
		} elseif ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert_Slack ) {
			$said = self::cut( trim( wp_strip_all_tags( $raw ) ), 100 );

			if ( 404 === $code || in_array( $said, [ 'no_service', 'no_team', 'invalid_token', 'team_disabled' ], true ) ) {
				return __( 'Slack no longer accepts this webhook link: it was removed, or its app was uninstalled. Create a new one and paste it into the form’s settings.', 'epicforms' );
			}

			if ( 410 === $code || 'channel_is_archived' === $said ) {
				return __( 'The Slack channel of this webhook is archived. Create a webhook for another channel and paste it into the form’s settings.', 'epicforms' );
			}

			if ( 403 === $code ) {
				/* translators: %s: Slack's own error code. */
				return sprintf( __( 'Slack won’t let this webhook post in its channel (%s).', 'epicforms' ), $said );
			}
		} else {
			$said = is_array( $json ) ? (string) ( $json['message'] ?? '' ) : '';
			$err  = is_array( $json ) ? (int) ( $json['code'] ?? 0 ) : 0;

			if ( 404 === $code || 10015 === $err ) {
				return __( 'Discord no longer accepts this webhook link: it was deleted. Create a new one and paste it into the form’s settings.', 'epicforms' );
			}

			if ( 401 === $code || 50027 === $err ) {
				return __( 'Discord doesn’t accept this webhook link. Copy it again from the channel’s Integrations settings.', 'epicforms' );
			}
		}

		if ( 429 === $code ) {
			/* translators: %s: Telegram, Slack or Discord. */
			return sprintf( __( '%s is limiting how many messages this site sends. Try again in a minute.', 'epicforms' ), $name );
		}

		$said = '' !== trim( $said ) ? self::cut( trim( $said ), 200 ) : __( 'no reason given', 'epicforms' );

		/* translators: 1: Telegram, Slack or Discord. 2: HTTP status code. 3: the service's own explanation. */
		return sprintf( __( '%1$s refused the message (HTTP %2$d): %3$s', 'epicforms' ), $name, $code, $said );
	}

	/**
	 * A reason with the alert's secrets taken out: the bot token and the
	 * webhook link, whole or in parts. (The action log also cuts every link
	 * down to its host.)
	 *
	 * @param Epicformbuilder_Models_Form_Json_Action_Alert $action The alert.
	 * @param string                                        $reason Reason.
	 *
	 * @return string
	 */
	public static function hide_secrets( Epicformbuilder_Models_Form_Json_Action_Alert $action, string $reason ): string {
		$secrets = [];

		if ( $action instanceof Epicformbuilder_Models_Form_Json_Action_Alert_Telegram ) {
			$token     = trim( $action->bot_token );
			$secrets[] = $token;
			$secrets[] = (string) substr( (string) strstr( $token, ':' ), 1 );
		} else {
			$url       = trim( (string) ( $action->webhook_url ?? '' ) );
			$secrets[] = $url;
			$secrets[] = (string) wp_parse_url( $url, PHP_URL_PATH );

			foreach ( explode( '/', (string) wp_parse_url( $url, PHP_URL_PATH ) ) as $part ) {
				// The ids and the token in the path (not "api", "services", ...).
				if ( strlen( $part ) >= 8 ) {
					$secrets[] = $part;
				}
			}
		}

		$secrets = array_filter( array_unique( $secrets ), static fn( string $secret ): bool => strlen( $secret ) >= 8 );

		// Longest first, so a whole link goes before its parts.
		usort( $secrets, static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a ) );

		return str_replace( $secrets, '[hidden]', $reason );
	}

	/**
	 * The public form's view of an alert: nothing but what every action
	 * has. The renderer needs nothing from it, and its settings are secrets.
	 *
	 * @param array $action The action as an array.
	 *
	 * @return array
	 */
	public static function for_public( array $action ): array {
		return array_intersect_key( $action, array_flip( [ 'id', 'component', 'label', 'hook', 'active' ] ) );
	}

	/**
	 * Providers some published form sends alerts to (active, with a token or
	 * webhook link). Cached; forgotten on publish and delete.
	 *
	 * @return string[] Provider slugs.
	 */
	public static function configured_providers(): array {
		$cached = get_transient( Epicformbuilder_Owner::key( self::PROVIDERS_TRANSIENT ) );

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
					$secret    = is_array( $action ) ? ( $action['botToken'] ?? $action['webhookUrl'] ?? '' ) : '';

					if ( isset( $components[ $component ] ) && ! empty( $action['active'] ) && is_string( $secret ) && '' !== trim( $secret ) ) {
						$found[ $components[ $component ] ] = true;
					}
				}
			}

			$start += $batch;
			$more   = count( $rows ) === $batch && $start < 10000;
		} while ( $more );

		$providers = array_values( array_intersect( self::providers(), array_keys( $found ) ) );

		set_transient( Epicformbuilder_Owner::key( self::PROVIDERS_TRANSIENT ), $providers, DAY_IN_SECONDS );

		return $providers;
	}

	/**
	 * Names of the providers some published form sends alerts to, for the
	 * suggested privacy-policy text.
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
