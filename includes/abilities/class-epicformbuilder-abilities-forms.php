<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Symfony\Component\Uid\Uuid;

require_once __DIR__ . '/../services/class-epicformbuilder-services-agent-forms.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
require_once __DIR__ . '/../handlers/class-epicformbuilder-handlers-rest-api-forms-get.php';
require_once __DIR__ . '/../handlers/class-epicformbuilder-handlers-rest-api-form-create.php';
require_once __DIR__ . '/../handlers/class-epicformbuilder-handlers-rest-api-form-draft-update.php';
require_once __DIR__ . '/../handlers/class-epicformbuilder-handlers-rest-api-form-draft-publish.php';

/**
 * Execute callbacks of the form abilities (see Epicformbuilder_Abilities).
 * Each runs the dashboard's own REST handler or repository, so drafts,
 * revisions and statistics behave exactly as in the editor.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Abilities_Forms {

	/**
	 * Runs epicforms/list-forms.
	 *
	 * @param array $input Input.
	 *
	 * @return array|WP_Error
	 */
	public static function list( $input = [] ) {
		$input = is_array( $input ) ? $input : [];
		$start = max( 0, (int) ( $input['start'] ?? 0 ) );
		$limit = min( 100, max( 1, (int) ( $input['limit'] ?? 20 ) ) );

		$request = new WP_REST_Request( 'GET' );
		$request->set_param( 'start', $start );
		$request->set_param( 'limit', $limit );

		$data = self::data( Epicformbuilder_Handlers_REST_API_Forms_Get::callback( $request ) );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$forms = array_map(
			static fn( array $form ) => [
				'id'          => (string) $form['uid'],
				'title'       => (string) $form['title'],
				'description' => (string) $form['description'],
				'published'   => isset( $form['publishedUTC'] ),
				'publishedAt' => isset( $form['publishedUTC'] ) ? gmdate( 'c', (int) $form['publishedUTC'] ) : null,
				'entries'     => [
					'today' => (int) ( $form['statistics']['day'] ?? 0 ),
					'week'  => (int) ( $form['statistics']['week'] ?? 0 ),
					'month' => (int) ( $form['statistics']['month'] ?? 0 ),
				],
				'editUrl'     => self::edit_url( (string) $form['uid'] ),
			],
			$data
		);

		return [
			'forms' => array_values( $forms ),
			'start' => $start,
			'limit' => $limit,
		];
	}

	/**
	 * Runs epicforms/get-form.
	 *
	 * @param array $input Input.
	 *
	 * @return array|WP_Error
	 */
	public static function get( $input = [] ) {
		$draft = self::draft( (string) ( $input['form_id'] ?? '' ) );

		if ( is_wp_error( $draft ) ) {
			return $draft;
		}

		return self::output( $draft );
	}

	/**
	 * Runs epicforms/create-form.
	 *
	 * @param array $input Input.
	 *
	 * @return array|WP_Error
	 */
	public static function create( $input = [] ) {
		$problems = Epicformbuilder_Services_Form_Creation::problems( 'agent', [] );
		if ( [] !== $problems ) {
			return Epicformbuilder_Services_Form_Creation::refusal( $problems );
		}

		$uid   = Uuid::v4()->toRfc4122();
		$built = ( new Epicformbuilder_Services_Agent_Forms() )->build( is_array( $input ) ? $input : [], null, $uid );

		if ( is_wp_error( $built ) ) {
			return $built;
		}

		try {
			$draft = Epicformbuilder_Handlers_REST_API_Form_Create::save_new( $uid, $built['form'] );
		} catch ( Exception $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
		}

		if ( $draft instanceof Epicformbuilder_Models_No_Form ) {
			return new WP_Error( 'epicforms_rest_api_failure', __( 'The form could not be saved.', 'epicforms' ), [ 'status' => 500 ] );
		}

		return self::output( self::draft( $uid ), $built['warnings'] );
	}

	/**
	 * Runs epicforms/update-form.
	 *
	 * @param array $input Input.
	 *
	 * @return array|WP_Error
	 */
	public static function update( $input = [] ) {
		$input = is_array( $input ) ? $input : [];
		$uid   = (string) ( $input['form_id'] ?? '' );
		$draft = self::draft( $uid );

		if ( is_wp_error( $draft ) ) {
			return $draft;
		}

		unset( $input['form_id'] );

		$built = ( new Epicformbuilder_Services_Agent_Forms() )->build( $input, self::json( $draft ), $draft->uid );

		if ( is_wp_error( $built ) ) {
			return $built;
		}

		// The editor's own save: PATCH admin/drafts/{form} with the whole form.
		$request = new WP_REST_Request( 'PATCH' );
		$request->set_url_params( [ 'form' => $draft->uid ] );
		$request->set_body( (string) wp_json_encode( $built['form'], JSON_UNESCAPED_SLASHES ) );

		$saved = self::data( Epicformbuilder_Handlers_REST_API_Form_Draft_Update::callback( $request ) );

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return self::output( self::draft( $draft->uid ), $built['warnings'] );
	}

	/**
	 * Runs epicforms/publish-form.
	 *
	 * @param array $input Input.
	 *
	 * @return array|WP_Error
	 */
	public static function publish( $input = [] ) {
		$draft = self::draft( (string) ( $input['form_id'] ?? '' ) );

		if ( is_wp_error( $draft ) ) {
			return $draft;
		}

		$problems = Epicformbuilder_Services_Agent_Forms::publish_problems( self::json( $draft ) );

		if ( [] !== $problems ) {
			return new WP_Error(
				'epicforms_form_not_publishable',
				/* translators: %s: the problems, one sentence each. */
				sprintf( __( 'The form wasn’t published: %s', 'epicforms' ), implode( ' ', $problems ) ),
				[
					'status'   => 400,
					'problems' => $problems,
				]
			);
		}

		// The editor's own Publish: POST admin/drafts/{form}/publish.
		$request = new WP_REST_Request( 'POST' );
		$request->set_url_params( [ 'form' => $draft->uid ] );

		$result = self::data( Epicformbuilder_Handlers_REST_API_Form_Draft_Publish::callback( $request ) );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( empty( $result['result'] ) ) {
			return new WP_Error( 'epicforms_rest_api_failure', __( 'The form could not be published.', 'epicforms' ), [ 'status' => 500 ] );
		}

		$form = ( new Epicformbuilder_Repositories_Forms( new Epicformbuilder_Factories_Form() ) )->get( $draft->uid );

		return [
			'id'          => $draft->uid,
			'revision'    => (int) $form->revision,
			'publishedAt' => isset( $form->created_utc ) ? gmdate( 'c', $form->created_utc->getTimestamp() ) : null,
			'shortcode'   => self::shortcode( $draft->uid ),
			'editUrl'     => self::edit_url( $draft->uid ),
		];
	}

	// ---------------------------------------------------------------------
	// Helpers
	// ---------------------------------------------------------------------

	/**
	 * A form's draft (what the editor shows), or a not-found error. Deleted
	 * forms count as not found.
	 *
	 * @param string $uid Form UID.
	 *
	 * @return Epicformbuilder_Models_Form_Draft|WP_Error
	 */
	public static function draft( string $uid ) {
		try {
			$draft = ( new Epicformbuilder_Repositories_Form_Drafts( new Epicformbuilder_Factories_Form() ) )->get( $uid );
		} catch ( Exception $e ) {
			return new WP_Error( 'epicforms_rest_api_failure', $e->getMessage(), [ 'status' => 500 ] );
		}

		if ( ! $draft instanceof Epicformbuilder_Models_Form_Draft || ! empty( $draft->is_deleted ) ) {
			return new WP_Error( 'epicforms_form_not_found', __( 'There is no form with that id.', 'epicforms' ), [ 'status' => 404 ] );
		}

		return $draft;
	}

	/**
	 * A draft's form JSON as stored.
	 *
	 * @param Epicformbuilder_Models_Form_Draft $draft Draft.
	 *
	 * @return array
	 */
	private static function json( Epicformbuilder_Models_Form_Draft $draft ): array {
		$json = json_decode( (string) wp_json_encode( $draft->json, JSON_UNESCAPED_SLASHES ), true );

		unset( $json['published'] );

		return is_array( $json ) ? $json : [];
	}

	/**
	 * A form as the form abilities return it.
	 *
	 * @param Epicformbuilder_Models_Form_Draft|WP_Error $draft    Draft.
	 * @param string[]                                   $warnings What the agent should hear about.
	 *
	 * @return array|WP_Error
	 */
	private static function output( $draft, array $warnings = [] ) {
		if ( is_wp_error( $draft ) ) {
			return $draft;
		}

		$json      = self::json( $draft );
		$published = ( new Epicformbuilder_Repositories_Forms( new Epicformbuilder_Factories_Form() ) )->get( $draft->uid );
		$is_live   = $published instanceof Epicformbuilder_Models_Form && empty( $published->is_deleted );
		$live_json = $is_live ? json_decode( (string) wp_json_encode( $published->json, JSON_UNESCAPED_SLASHES ), true ) : null;

		if ( is_array( $live_json ) ) {
			unset( $live_json['published'] );
		}

		return ( new Epicformbuilder_Services_Agent_Forms() )->view( $json ) + [
			'published'             => $is_live,
			'revision'              => $is_live ? (int) $published->revision : null,
			'publishedAt'           => $is_live ? gmdate( 'c', $published->created_utc->getTimestamp() ) : null,
			'hasUnpublishedChanges' => ! $is_live || $live_json != $json, // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- key order of stored JSON may differ.
			'shortcode'             => self::shortcode( $draft->uid ),
			'editUrl'               => self::edit_url( $draft->uid ),
			'warnings'              => array_values( $warnings ),
		];
	}

	/**
	 * A handler's response data as plain arrays, or its error.
	 *
	 * @param WP_REST_Response|WP_Error $response Response.
	 *
	 * @return array|WP_Error
	 */
	public static function data( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = json_decode( (string) wp_json_encode( rest_ensure_response( $response )->get_data() ), true );

		return is_array( $data ) ? $data : [];
	}

	/**
	 * The form editor's address.
	 *
	 * @param string $uid Form UID.
	 *
	 * @return string
	 */
	public static function edit_url( string $uid ): string {
		return admin_url( 'admin.php?page=epicforms#/editor/' . rawurlencode( $uid ) . '/fields' );
	}

	/**
	 * The shortcode that shows a form.
	 *
	 * @param string $uid Form UID.
	 *
	 * @return string
	 */
	private static function shortcode( string $uid ): string {
		return sprintf( '[epicforms id="%s"]', $uid );
	}
}
