<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-ai-provider.php';

/**
 * Core's AI provider: the AI Client of WordPress 7.0+, with the AI service
 * and API key the site owner connected in Settings > Connectors (OpenAI,
 * Anthropic, Google, or any other provider plugin). The owner pays that
 * service directly; nothing goes through Epic Forms.
 *
 * On WordPress before 7.0 (no `wp_ai_client_prompt()`) the provider is
 * simply not available.
 *
 * Asks for JSON matching the reply schema where the chosen model supports
 * structured output, then for plain JSON output, then for text; core reads
 * the JSON out of whatever comes back.
 *
 * @since 1.2.0
 */
class Epicformbuilder_AI_Provider_WordPress extends Epicformbuilder_AI_Provider {

	/**
	 * Provider id.
	 */
	const ID = 'wordpress';

	/**
	 * Seconds to wait for the model.
	 */
	const TIMEOUT = 90;

	/**
	 * Builds a prompt builder for a text: `wp_ai_client_prompt` unless a
	 * test hands in its own.
	 *
	 * @var callable|null
	 */
	private $factory;

	/**
	 * Builds the provider.
	 *
	 * @param callable|null $factory Optional prompt-builder factory (tests).
	 */
	public function __construct( ?callable $factory = null ) {
		$this->factory = $factory;
	}

	/**
	 * Whether this WordPress has the AI Client (7.0+).
	 *
	 * @return bool
	 */
	public static function client_exists(): bool {
		return function_exists( 'wp_ai_client_prompt' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return self::ID;
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return __( 'Your AI connection', 'epicforms' );
	}

	/**
	 * Whether a connected service has a model that can generate text.
	 *
	 * @return bool
	 */
	public function available(): bool {
		if ( null === $this->factory && ! static::client_exists() ) {
			return false;
		}

		if ( function_exists( 'wp_supports_ai' ) && ! wp_supports_ai() ) {
			return false;
		}

		try {
			return true === $this->builder( 'Hello' )->is_supported_for_text_generation();
		} catch ( Throwable $e ) {
			return false;
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function status(): array {
		$connectors = admin_url( 'options-connectors.php' );

		if ( null === $this->factory && ! static::client_exists() ) {
			return [
				'note' => __( 'The AI Assistant can use an AI service you connect to WordPress, with your own API key. That needs WordPress 7.0 or later.', 'epicforms' ),
				'link' => current_user_can( 'update_core' ) ? [
					'url'   => admin_url( 'update-core.php' ),
					'label' => __( 'Update WordPress', 'epicforms' ),
				] : null,
			];
		}

		if ( function_exists( 'wp_supports_ai' ) && ! wp_supports_ai() ) {
			return [
				'note' => __( 'AI features are switched off on this site.', 'epicforms' ),
				'link' => null,
			];
		}

		if ( ! $this->available() ) {
			return [
				'note' => __( 'Connect an AI service (OpenAI, Anthropic or Google) with your own API key in Settings > Connectors. The AI Assistant then uses it to build and edit your forms; the service bills you for what you use.', 'epicforms' ),
				'link' => [
					'url'   => $connectors,
					'label' => __( 'Open Connectors', 'epicforms' ),
				],
			];
		}

		$names = self::connected_names();

		return [
			'note' => [] === $names
				? __( 'Uses the AI service connected in Settings > Connectors, with your own key.', 'epicforms' )
				/* translators: %s: list of AI services, e.g. "OpenAI". */
				: sprintf( __( 'Uses your %s connection from Settings > Connectors, with your own key.', 'epicforms' ), implode( ', ', $names ) ),
			'link' => [
				'url'   => $connectors,
				'label' => __( 'Manage connections', 'epicforms' ),
			],
		];
	}

	/**
	 * Names of the AI services with credentials set up.
	 *
	 * @return string[]
	 */
	public static function connected_names(): array {
		$client = '\WordPress\AiClient\AiClient';

		if ( ! class_exists( $client ) ) {
			return [];
		}

		$names = [];

		try {
			$registry = $client::defaultRegistry();

			foreach ( $registry->getRegisteredProviderIds() as $id ) {
				if ( $registry->isProviderConfigured( $id ) ) {
					$class   = $registry->getProviderClassName( $id );
					$names[] = (string) $class::metadata()->getName();
				}
			}
		} catch ( Throwable $e ) {
			return [];
		}

		return array_values( array_filter( $names ) );
	}

	/**
	 * Models to prefer, best first; the first one a connected service offers
	 * is used, else the AI Client's own choice.
	 *
	 * @return string[]
	 */
	public static function model_preference(): array {
		/**
		 * Filters the models the AI Assistant prefers, best first (model ids,
		 * as the provider plugins name them). The first one a connected AI
		 * service offers is used; with none of them, the AI Client picks.
		 *
		 * @since 1.2.0
		 *
		 * @param string[] $models Model ids.
		 */
		$models = apply_filters( 'epicforms_ai_model_preference', [ 'gpt-5-mini', 'gpt-4.1-mini', 'claude-sonnet-4-5', 'claude-haiku-4-5', 'gemini-2.5-flash', 'gemini-2.5-pro' ] );

		return array_values( array_filter( (array) $models, static fn( $m ) => is_string( $m ) && '' !== $m ) );
	}

	/**
	 * Sends the request through the AI Client.
	 *
	 * @param Epicformbuilder_AI_Request $request The assistant's request.
	 *
	 * @return string|WP_Error The model's text, or an error for the administrator.
	 */
	public function complete( Epicformbuilder_AI_Request $request ) {
		if ( null === $this->factory && ! static::client_exists() ) {
			return new WP_Error( 'epicforms_ai_no_client', __( 'This WordPress has no AI Client. It needs WordPress 7.0 or later.', 'epicforms' ), [ 'status' => 503 ] );
		}

		$error = null;

		// Structured output first, then plain JSON, then text; each only when a model supports it.
		foreach ( [ 'schema', 'json', 'text', 'inline' ] as $mode ) {
			$builder = $this->request_builder( $request, $mode );

			if ( true !== $builder->is_supported_for_text_generation() ) {
				continue;
			}

			$text = $builder->generate_text();

			if ( ! is_wp_error( $text ) ) {
				return (string) $text;
			}

			$error  = $text;
			$status = (int) ( $text->get_error_data()['status'] ?? 0 );

			// A model that refuses the output format answers 400; anything else won't improve by asking again.
			if ( ! in_array( $text->get_error_code(), [ 'prompt_client_error', 'prompt_invalid_argument' ], true ) || ! in_array( $status, [ 400, 422 ], true ) || 'inline' === $mode ) {
				break;
			}
		}

		return null === $error
			? new WP_Error( 'epicforms_ai_no_model', __( 'None of the connected AI services offers a model that can write text. Check Settings > Connectors.', 'epicforms' ), [ 'status' => 503 ] )
			: self::error( $error );
	}

	/**
	 * A prompt builder for one way of asking.
	 *
	 * @param Epicformbuilder_AI_Request $request Request.
	 * @param string                     $mode    `schema`, `json`, `text`, or `inline` (system prompt in the message).
	 *
	 * @return object
	 */
	private function request_builder( Epicformbuilder_AI_Request $request, string $mode ) {
		$text    = 'inline' === $mode ? $request->system . "\n\n" . $request->prompt : $request->prompt;
		$builder = $this->builder( $text );

		if ( 'inline' !== $mode ) {
			$builder = $builder->using_system_instruction( $request->system );
		}

		if ( 'schema' === $mode ) {
			$builder = $builder->as_json_response( $request->schema );
		} elseif ( 'json' === $mode ) {
			$builder = $builder->as_json_response();
		}

		$preference = self::model_preference();

		if ( [] !== $preference ) {
			$builder = $builder->using_model_preference( ...$preference );
		}

		$options = '\WordPress\AiClient\Providers\Http\DTO\RequestOptions';

		if ( class_exists( $options ) ) {
			$builder = $builder->using_request_options( $options::fromArray( [ $options::KEY_TIMEOUT => (float) self::TIMEOUT ] ) );
		}

		return $builder;
	}

	/**
	 * A prompt builder for a text.
	 *
	 * @param string $text Prompt text.
	 *
	 * @return object
	 */
	private function builder( string $text ) {
		return null !== $this->factory ? call_user_func( $this->factory, $text ) : wp_ai_client_prompt( $text );
	}

	/**
	 * The assistant's error for an AI Client error.
	 *
	 * @param WP_Error $error AI Client error.
	 *
	 * @return WP_Error
	 */
	public static function error( WP_Error $error ): WP_Error {
		$status = (int) ( $error->get_error_data()['status'] ?? 0 );
		$detail = mb_substr( wp_strip_all_tags( $error->get_error_message() ), 0, 300 );

		switch ( true ) {
			case 'prompt_prevented' === $error->get_error_code():
				$message = __( 'AI requests are switched off on this site.', 'epicforms' );
				$status  = 503;
				break;
			case 'prompt_network_error' === $error->get_error_code():
				$message = __( 'The AI service couldn’t be reached. Try again in a moment.', 'epicforms' );
				$status  = 503;
				break;
			case in_array( $status, [ 401, 403 ], true ):
				$message = __( 'The AI service refused the API key. Check it in Settings > Connectors.', 'epicforms' );
				break;
			case 429 === $status:
				$message = __( 'The AI service says you have reached a rate or spending limit. Try again later, or check your plan with the service.', 'epicforms' );
				break;
			default:
				/* translators: %s: the AI service's error message. */
				$message = '' !== $detail ? sprintf( __( 'The AI service couldn’t answer: %s', 'epicforms' ), $detail ) : __( 'The AI service couldn’t answer. Try again in a moment.', 'epicforms' );
		}

		// The service's own status stays out of the response: a 401 there must not read as "logged out" here.
		return new WP_Error( 'epicforms_ai_provider_error', $message, [ 'status' => 503 === $status ? 503 : 502 ] );
	}
}
