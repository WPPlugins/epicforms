<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One request of the form editor's AI Assistant, as core hands it to a
 * provider (Epicformbuilder_AI_Provider::complete()).
 *
 * A provider that calls a model directly sends `system` as the system
 * instruction and `prompt` as the user message, and asks for JSON matching
 * `schema` where the model supports it. A provider that forwards to a
 * service with its own prompt can send `messages`, `form` and
 * `catalog_entries()` instead.
 *
 * @since 1.2.0
 */
final class Epicformbuilder_AI_Request {

	/**
	 * The conversation, oldest first: `[ role => user|assistant, content ]`.
	 * The last message is the user's new request.
	 *
	 * @var array<int, array{role: string, content: string}>
	 */
	public array $messages;

	/**
	 * The form being edited, as the editor holds it, or null for none.
	 *
	 * @var array|null
	 */
	public ?array $form;

	/**
	 * The catalog the reply is checked against: `components`,
	 * `operations`, `instructions` (see Epicformbuilder_Services_AI_Catalog).
	 *
	 * @var array
	 */
	public array $catalog;

	/**
	 * Core's system prompt.
	 *
	 * @var string
	 */
	public string $system;

	/**
	 * The user message: the current form, the conversation so far and the
	 * new request.
	 *
	 * @var string
	 */
	public string $prompt;

	/**
	 * JSON schema of the reply object.
	 *
	 * @var array
	 */
	public array $schema;

	/**
	 * Builds the request.
	 *
	 * @param array      $messages Conversation.
	 * @param array|null $form     Current form.
	 * @param array      $catalog  Catalog.
	 * @param string     $system   System prompt.
	 * @param string     $prompt   User message.
	 * @param array      $schema   Reply schema.
	 */
	public function __construct( array $messages, ?array $form, array $catalog, string $system, string $prompt, array $schema ) {
		$this->messages = $messages;
		$this->form     = $form;
		$this->catalog  = $catalog;
		$this->system   = $system;
		$this->prompt   = $prompt;
		$this->schema   = $schema;
	}

	/**
	 * The field components as `[ name, desc, props ]` entries, `props` being
	 * a comma-separated list of the properties the AI may set: the catalog
	 * format of a service that builds its own prompt.
	 *
	 * @return array<int, array{name: string, desc: string, props: string}>
	 */
	public function catalog_entries(): array {
		$entries = [];

		foreach ( $this->catalog['components'] ?? [] as $name => $component ) {
			if ( 'field' !== ( $component['kind'] ?? '' ) || empty( $component['addable'] ) ) {
				continue;
			}

			$entries[] = [
				'name'  => (string) $name,
				'desc'  => (string) ( $component['description'] ?? '' ),
				'props' => implode( ', ', array_keys( $component['props'] ?? [] ) ),
			];
		}

		return $entries;
	}
}
