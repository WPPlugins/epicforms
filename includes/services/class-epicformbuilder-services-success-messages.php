<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-action.php';
require_once __DIR__ . '/class-epicformbuilder-services-text-tags.php';

/**
 * The success messages a visitor sees once their submission is stored, with
 * each `#tag` filled in from their own answers ("Thanks #first_name, you
 * paid #payment").
 *
 * The form's Success message actions hold plain text. Core renders those
 * that mention a tag on the server, from the stored submission, so what the
 * visitor reads is what was recorded: a payment's tag shows the amount the
 * server charged, never a figure from the browser. The create response
 * carries them as `messages` (action id => text); the browser shows the
 * filled text instead of the template. Messages without a `#` are left to
 * the browser as before.
 *
 * @since 1.2.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Success_Messages {

	/**
	 * Longest message, in characters.
	 *
	 * @var int
	 */
	public const MAX = 2000;

	/**
	 * The filled-in text of every active Success message that mentions a tag.
	 *
	 * @param Epicformbuilder_Models_Submission $submission The stored submission.
	 * @param Epicformbuilder_Models_Form       $form       The form it answers.
	 *
	 * @return array<string, string> Action id => plain text.
	 */
	public static function render( $submission, $form ): array {
		$messages = [];
		$answers  = null;

		foreach ( (array) ( $form->json->actions ?? [] ) as $action ) {
			if ( ! is_object( $action )
				|| Epicformbuilder_Models_Form_Json_Action::TYPE_SUCCESS_MESSAGE !== ( $action->component ?? '' )
				|| empty( $action->active )
				|| ! isset( $action->id, $action->message )
				|| false === strpos( (string) $action->message, '#' ) ) {
				continue;
			}

			$answers = $answers ?? Epicformbuilder_Services_Text_Tags::answers( $submission, $form );
			$text    = Epicformbuilder_Services_Text_Tags::plain_text( mb_substr( (string) $action->message, 0, self::MAX ) );

			$messages[ (string) $action->id ] = Epicformbuilder_Services_Text_Tags::cut(
				trim( Epicformbuilder_Services_Text_Tags::fill( $text, $submission, $form, $answers ) ),
				self::MAX
			);
		}

		return $messages;
	}
}
