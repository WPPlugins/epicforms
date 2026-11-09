<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-ai-request.php';

/**
 * An AI service the form editor's AI Assistant can send a request to.
 *
 * Core ships one provider, `wordpress` (Epicformbuilder_AI_Provider_WordPress):
 * the AI Client in WordPress 7.0+, which uses the provider and API key the
 * site owner connected in Settings > Connectors. An add-on adds others
 * through the `epicforms_ai_providers` filter; the assistant then offers
 * every provider that is available and the site owner picks one.
 *
 * Core builds the whole request (system prompt, component catalog, the
 * current form, the conversation, a JSON schema of the reply) and checks
 * whatever comes back against the same catalog before the editor sees it,
 * so a provider only carries the request to a model and returns its answer.
 *
 * Messages in returned WP_Errors are shown to the administrator in the
 * assistant: keep them plain and free of secrets.
 *
 * @since 1.2.0
 */
abstract class Epicformbuilder_AI_Provider {

	/**
	 * Stable id: lowercase letters, digits, `-` and `_`, e.g. `wordpress`.
	 *
	 * @return string
	 */
	abstract public function id(): string;

	/**
	 * Name shown in the assistant, e.g. "Your AI connection".
	 *
	 * @return string
	 */
	abstract public function label(): string;

	/**
	 * Whether the provider can take a request right now (a key or an
	 * account is connected, credits are left, ...).
	 *
	 * @return bool
	 */
	abstract public function available(): bool;

	/**
	 * What the assistant shows under the provider's name: a short plain-text
	 * `note` (what it uses, a balance, or what to do to make it available)
	 * and an optional `link` (`url` + `label`), e.g. to the place where the
	 * owner connects it or tops it up.
	 *
	 * @return array{note: string, link: array{url: string, label: string}|null}
	 */
	public function status(): array {
		return [
			'note' => '',
			'link' => null,
		];
	}

	/**
	 * Sends the request and returns the model's answer: the reply text (core
	 * parses the JSON out of it), the decoded reply object
	 * (`type`, `message`, `form`, `operations`), or an error.
	 *
	 * @param Epicformbuilder_AI_Request $request The assistant's request.
	 *
	 * @return string|array|WP_Error
	 */
	abstract public function complete( Epicformbuilder_AI_Request $request );
}
