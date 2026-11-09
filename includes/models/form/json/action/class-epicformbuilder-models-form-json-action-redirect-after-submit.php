<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Class Json Action.
 *
 * @package Form\Actions
 */

require_once __DIR__ . '/../class-epicformbuilder-models-form-json-action.php';

/**
 * Class Json Action Redirect After Submit.
 *
 * Sends the visitor to another page once their submission is stored. Stored
 * with the component name `Redirect` (Action::TYPE_REDIRECT) and the same
 * JSON shape the Epic Forms Pro Redirect used, so forms saved with it keep
 * working. A form may have several: the browser runs the first active one
 * the form's rules don't hide.
 *
 * The redirect itself happens in the browser, so nothing runs here on
 * submit. The URL is not a secret (the visitor's browser goes there), but
 * only an http(s) address ever reaches the public form: see safe_url().
 *
 * Deliberately not named Epicformbuilder_Models_Form_Json_Action_Redirect:
 * Epic Forms Pro 1.2.0 and older declare that class themselves, so core
 * declaring it too would be a fatal "cannot declare class" error.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Models_Form_Json_Action_Redirect_After_Submit extends Epicformbuilder_Models_Form_Json_Action {

	/**
	 * The address to send the visitor to.
	 *
	 * @var string
	 */
	public string $url = '';

	/**
	 * The URL ready to navigate to: an absolute http(s) address passed
	 * through esc_url_raw(), or '' for anything else (no scheme, another
	 * scheme such as `javascript:`, whitespace inside, not a string).
	 *
	 * @param mixed $url Stored URL.
	 *
	 * @return string
	 */
	public static function safe_url( $url ): string {
		if ( ! is_string( $url ) ) {
			return '';
		}

		$url = trim( $url );

		// The same test the browser applies before it navigates (src/common/services/SafeRedirect.ts).
		if ( 1 !== preg_match( '#^https?://\S+$#i', $url ) ) {
			return '';
		}

		return esc_url_raw( $url, [ 'http', 'https' ] );
	}

	/**
	 * Frontend application uses SnakeCase variable notations,
	 * so we must use JsonSerializable to prepare proper variable names for it.
	 *
	 * A valid address is stored cleaned up; anything else is kept as typed,
	 * so the form editor still shows it and refuses to publish it.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		$safe = self::safe_url( $this->url );

		return array_merge(
			parent::jsonSerialize(),
			[
				'url' => '' !== $safe ? $safe : $this->url,
			]
		);
	}

	/**
	 * Narrows a Redirect action, as sent to the public form, to an address
	 * the browser may go to: `url` becomes '' unless it is a safe http(s)
	 * one. Other actions are returned unchanged.
	 *
	 * @param array $action Action data, as an array.
	 *
	 * @return array
	 */
	public static function for_public( array $action ): array {
		if ( Epicformbuilder_Models_Form_Json_Action::TYPE_REDIRECT !== ( $action['component'] ?? null ) ) {
			return $action;
		}

		$action['url'] = self::safe_url( $action['url'] ?? '' );

		return $action;
	}
}
