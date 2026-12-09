<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Symfony\Component\Uid\Uuid;

require_once __DIR__ . '/class-epicformbuilder-services-logger.php';
require_once __DIR__ . '/class-epicformbuilder-services-form-creation.php';
require_once __DIR__ . '/../handlers/class-epicformbuilder-handlers-rest-api-form-create.php';
require_once __DIR__ . '/../handlers/class-epicformbuilder-handlers-rest-api-form-draft-publish.php';
require_once __DIR__ . '/../templates/class-epicformbuilder-templates-form-structure.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';

/**
 * The starter form: a published contact form for an owner that has no forms
 * at all, so a new site has a form to embed straight away.
 *
 * The call is ensure(), for the current owner. Plugin activation calls it,
 * and so does an add-on that brings in new owners, from its own install step.
 * It creates and publishes the form only when the owner has no forms at all
 * (deleted ones count as forms), so calling it again, for example when the
 * plugin is reactivated, creates nothing. It returns the new form's uid, or
 * null when it created nothing, and it never throws.
 *
 * @since 1.6.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
final class Epicformbuilder_Services_Starter_Form {

	/**
	 * The template the starter form is made from.
	 */
	private const ALIAS = 'contact';

	/**
	 * Creates and publishes a contact form when the current owner has no forms.
	 *
	 * Never throws: a failure is written to the Epic Forms log and answered
	 * with null. If publishing fails, the saved draft stays as an ordinary
	 * unpublished form.
	 *
	 * @since 1.6.0
	 *
	 * @return string|null The new form's uid; null when nothing was created
	 *                     (the owner is unknown or already has a form, an
	 *                     add-on refused, or creating it failed).
	 */
	public static function ensure(): ?string {
		try {
			if ( ! Epicformbuilder_Owner::known() ) {
				return null;
			}

			if ( self::owner_has_drafts() || [] !== Epicformbuilder_Services_Form_Creation::problems( 'starter', [ 'alias' => self::ALIAS ] ) ) {
				return null;
			}

			return self::create();
		} catch ( Throwable $e ) {
			self::log( get_class( $e ) . ': ' . $e->getMessage() );
			return null;
		}
	}

	/**
	 * Saves and publishes the contact form.
	 *
	 * @return string The new form's uid.
	 *
	 * @throws RuntimeException A step failed.
	 */
	private static function create(): string {
		$uid       = Uuid::v4()->toRfc4122();
		$structure = Epicformbuilder_Templates_Form_Structure::get_form_structure_by_alias( self::ALIAS, $uid, __( 'Contact Form', 'epicforms' ), '' );
		if ( empty( $structure['steps'] ) ) {
			throw new RuntimeException( 'The contact template could not be read.' );
		}

		$draft = Epicformbuilder_Handlers_REST_API_Form_Create::save_new( $uid, $structure );
		if ( $draft instanceof Epicformbuilder_Models_No_Form ) {
			throw new RuntimeException( 'The draft could not be saved.' );
		}

		// The editor's own Publish, as the Abilities API's publish-form does it.
		$request = new WP_REST_Request( 'POST' );
		$request->set_url_params( [ 'form' => $uid ] );
		$response = Epicformbuilder_Handlers_REST_API_Form_Draft_Publish::callback( $request );

		if ( ! $response instanceof WP_REST_Response || true !== ( $response->get_data()['result'] ?? null ) ) {
			$why = is_wp_error( $response ) ? ': ' . $response->get_error_message() : '.';
			throw new RuntimeException( 'The form could not be published' . $why ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Caught in ensure() and logged, never output.
		}

		return $uid;
	}

	/**
	 * Whether the current owner has any drafts row, deleted or not.
	 *
	 * @return bool
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told.
	 */
	private static function owner_has_drafts(): bool {
		return null !== Epicformbuilder_Db::get_var( 'SELECT 1 FROM {epicforms_form_drafts} WHERE {owner} LIMIT 1' );
	}

	/**
	 * Writes one line to the Epic Forms log.
	 *
	 * @param string $why What went wrong.
	 *
	 * @return void
	 */
	private static function log( string $why ): void {
		Epicformbuilder_Services_Logger::log( 'The starter form wasn\'t created: ' . $why, Epicformbuilder_Services_Logger::LEVEL_ERROR );
	}
}
