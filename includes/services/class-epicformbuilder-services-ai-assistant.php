<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../ai/class-epicformbuilder-ai-provider.php';
require_once __DIR__ . '/../ai/class-epicformbuilder-ai-provider-wordpress.php';
require_once __DIR__ . '/class-epicformbuilder-services-ai-catalog.php';
require_once __DIR__ . '/class-epicformbuilder-services-ai-prompt.php';
require_once __DIR__ . '/class-epicformbuilder-services-ai-reply.php';

/**
 * The form editor's AI Assistant on the server: which providers there are,
 * and one chat turn (build the request, send it to the chosen provider,
 * check the reply).
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_AI_Assistant {

	/**
	 * Every registered provider, core's `wordpress` first.
	 *
	 * @return array<string, Epicformbuilder_AI_Provider> id => provider.
	 */
	public static function providers(): array {
		$core = new Epicformbuilder_AI_Provider_WordPress();

		/**
		 * Filters the AI services the form editor's AI Assistant can use.
		 *
		 * Add each as `id => Epicformbuilder_AI_Provider` instance; the key
		 * must be the provider's own id(). Core's `wordpress` provider (the
		 * WordPress 7.0+ AI Client, with the key the owner connected in
		 * Settings > Connectors) is always first and can't be replaced. The
		 * assistant uses the first available provider unless the owner
		 * picks another one.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, Epicformbuilder_AI_Provider> $providers id => provider.
		 */
		$filtered  = apply_filters( 'epicforms_ai_providers', [ $core->id() => $core ] );
		$providers = [ $core->id() => $core ];

		foreach ( is_array( $filtered ) ? $filtered : [] as $id => $provider ) {
			if ( ! ( $provider instanceof Epicformbuilder_AI_Provider ) || ! is_string( $id ) || $id !== $provider->id()
				|| isset( $providers[ $id ] ) || 1 !== preg_match( '/^[a-z0-9_-]{1,40}$/D', $id ) ) {
				continue;
			}

			$providers[ $id ] = $provider;
		}

		return $providers;
	}

	/**
	 * What the panel needs: each provider (`id`, `label`, `ready`, `note`,
	 * `link`), the one to use by default, and the components' editor rules.
	 *
	 * @return array
	 */
	public static function status(): array {
		$list    = [];
		$default = null;

		foreach ( self::providers() as $id => $provider ) {
			try {
				$ready  = $provider->available();
				$status = $provider->status();
			} catch ( Throwable $e ) {
				$ready  = false;
				$status = [];
			}

			$link = is_array( $status['link'] ?? null ) && is_string( $status['link']['url'] ?? null ) && is_string( $status['link']['label'] ?? null )
				? [
					'url'   => self::safe_link( $status['link']['url'] ),
					'label' => $status['link']['label'],
				]
				: null;

			$list[] = [
				'id'    => $id,
				'label' => $provider->label(),
				'ready' => $ready,
				'note'  => is_string( $status['note'] ?? null ) ? $status['note'] : '',
				'link'  => null === $link || '' === $link['url'] ? null : $link,
			];

			if ( $ready && null === $default ) {
				$default = $id;
			}
		}

		$catalog    = Epicformbuilder_Services_AI_Catalog::get();
		$components = [];

		foreach ( $catalog['components'] as $name => $entry ) {
			$components[ $name ] = [
				'kind'  => $entry['kind'],
				'last'  => $entry['last'],
				'max'   => 'pinned' === $entry['kind'] ? 1 : $entry['max'],
				'group' => $entry['group'],
			];
		}

		return [
			'providers'  => $list,
			'provider'   => $default,
			'aiClient'   => Epicformbuilder_AI_Provider_WordPress::client_exists(),
			'components' => $components,
		];
	}

	/**
	 * A link a provider gave: an http(s) URL, or a `#/...` route of the
	 * Epic Forms admin app.
	 *
	 * @param string $url Link.
	 *
	 * @return string
	 */
	private static function safe_link( string $url ): string {
		if ( 1 === preg_match( '#^\#/[\w/.\-?=&%]*$#', $url ) ) {
			return $url;
		}

		return (string) esc_url_raw( $url, [ 'http', 'https' ] );
	}

	/**
	 * One chat turn.
	 *
	 * @param mixed      $messages Conversation as posted.
	 * @param array|null $form     The form being edited.
	 * @param string     $provider Provider id the owner picked ('' = default).
	 *
	 * @return array|WP_Error The checked reply plus `provider`.
	 */
	public static function chat( $messages, ?array $form, string $provider = '' ) {
		$messages = Epicformbuilder_Services_AI_Prompt::messages( $messages );

		if ( [] === $messages ) {
			return new WP_Error( 'epicforms_ai_bad_request', __( 'Type a message for the assistant.', 'epicforms' ), [ 'status' => 400 ] );
		}

		$chosen = self::pick( $provider );

		if ( null === $chosen ) {
			return new WP_Error( 'epicforms_ai_unavailable', __( 'No AI service is ready. Connect one to use the AI Assistant.', 'epicforms' ), [ 'status' => 503 ] );
		}

		$catalog = Epicformbuilder_Services_AI_Catalog::get();
		$request = new Epicformbuilder_AI_Request(
			$messages,
			$form,
			$catalog,
			Epicformbuilder_Services_AI_Prompt::system( $catalog ),
			Epicformbuilder_Services_AI_Prompt::user( $messages, $form ),
			Epicformbuilder_Services_AI_Prompt::schema( $catalog )
		);

		try {
			$raw = $chosen->complete( $request );
		} catch ( Throwable $e ) {
			$raw = new WP_Error( 'epicforms_ai_provider_error', __( 'The AI service couldn’t answer because of an error on this site.', 'epicforms' ), [ 'status' => 500 ] );
		}

		if ( is_wp_error( $raw ) ) {
			return $raw;
		}

		$raw   = is_string( $raw ) ? Epicformbuilder_Services_AI_Reply::parse( $raw ) : $raw;
		$reply = is_wp_error( $raw ) ? $raw : ( new Epicformbuilder_Services_AI_Reply( $catalog ) )->normalise( $raw, $form );

		if ( is_wp_error( $reply ) ) {
			return $reply;
		}

		$reply['provider'] = $chosen->id();

		/**
		 * Fires after the AI Assistant got a usable reply.
		 *
		 * @since 1.2.0
		 *
		 * @param string $provider The provider's id.
		 * @param array  $reply    The checked reply (`type`, `message`, `form`, `operations`, `warnings`).
		 */
		do_action( 'epicforms_ai_replied', $chosen->id(), $reply );

		return $reply;
	}

	/**
	 * The provider to use: the one asked for when it is available, else the
	 * first available one.
	 *
	 * @param string $wanted Provider id, or ''.
	 *
	 * @return Epicformbuilder_AI_Provider|null
	 */
	private static function pick( string $wanted ): ?Epicformbuilder_AI_Provider {
		$providers = self::providers();

		if ( '' !== $wanted && isset( $providers[ $wanted ] ) ) {
			return $providers[ $wanted ]->available() ? $providers[ $wanted ] : null;
		}

		foreach ( $providers as $provider ) {
			if ( $provider->available() ) {
				return $provider;
			}
		}

		return null;
	}
}
