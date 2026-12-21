<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Actions. */
require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
/* Repositories. */
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-statistics.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-file-storage.php';

/**
 * Epicformbuilder_Handlers_REST_API_Admin_Config
 */
class Epicformbuilder_Handlers_REST_API_Admin_Config implements Epicformbuilder_REST_API_Handler {

	/**
	 * The link the editor's Preview button opens a form at; '' hides the button.
	 *
	 * @since 1.7.0
	 *
	 * @return string
	 */
	private static function preview_url(): string {
		$url = add_query_arg(
			[
				'epicforms_preview' => '1',
				'_wpnonce'          => wp_create_nonce( 'epicforms_preview' ),
			],
			home_url( '/' )
		);

		/**
		 * Filters the link the form editor's Preview button opens (the form's
		 * id is appended as `&id=`). Return '' to hide the Preview button, for
		 * a site whose front end can't show the preview page.
		 *
		 * @since 1.7.0
		 *
		 * @param string $url The preview link on the site's front end.
		 */
		$filtered = apply_filters( 'epicforms_preview_url', $url );

		return is_string( $filtered ) ? $filtered : '';
	}

	/**
	 * Callback function
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 * @throws Exception Exception.
	 */
	public static function callback( WP_REST_Request $request ) {
		try {
			$routes = apply_filters( 'epicforms_routes', [] );

			$output = [
				'__NAMED_ROUTES__'  => $routes,
				'__USER__'          => [
					'settings'     => array(
						'timezone' => wp_timezone()->getName(),
						// Since 1.7.0: the user's language (WordPress locale), for dates and numbers.
						'locale'   => get_user_locale(),
					),
					'show_made_by' => (bool) Epicformbuilder_Owner_Settings::get( 'epicforms_show_made_by', false ),
					'preview_url'  => self::preview_url(),
				],
				'__WP_SETTINGS__'   => [
					'permalink_structure' => get_option( 'permalink_structure' ),
				],
				'__PLUGINS__'       => Epicformbuilder_Services_Addons::get_active(),
				// Since 1.2.0: the File field's Storage choices, and the largest
				// upload this server accepts (bytes).
				'__FILE_STORAGES__' => Epicformbuilder_Services_File_Storage::choices(),
				'__MAX_UPLOAD__'    => (int) wp_max_upload_size(),
				// Since 1.5.0: which dashboard sections are on (epicforms_admin_features).
				'__FEATURES__'      => Epicformbuilder_Services_Admin_Features::all(),
				// Since 1.5.0: whether the site's spam check keys are set (never the keys).
				'__SPAM_CHECK__'    => [
					'service'    => Epicformbuilder_Services_Spam_Check_Keys::service(),
					'siteKeySet' => '' !== Epicformbuilder_Services_Spam_Check_Keys::site_key(),
					'secretSet'  => '' !== Epicformbuilder_Services_Spam_Check_Keys::secret(),
				],
			];

			return new WP_REST_Response( $output );
		} catch ( Exception $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * Returns JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [
			// This tells the spec of JSON Schema we are using, which is draft 4.
			'$schema' => 'http://json-schema.org/draft-04/schema#',
			'oneOf'   => [
				[
					// The title property marks the identity of the resource.
					'title'      => 'config',
					'type'       => 'object',
					'properties' => [
						'__NAMED_ROUTES__' => [
							'description' => esc_html__( 'Application REST API routes.', 'epicforms' ),
							'type'        => 'array',
							'readonly'    => true,
							'items'       => [
								'type'       => 'object',
								'properties' => [],
							],
						],
						'__USER__'         => [
							'description' => esc_html__( 'User permissions and available features.', 'epicforms' ),
							'type'        => 'object',
							'readonly'    => true,
							'properties'  => [
								'timezone' => [
									'description' => esc_html__( 'Timezone.', 'epicforms' ),
									'type'        => 'string',
								],
							],
						],
						'__WP_SETTINGS__'  => [
							'description' => esc_html__( 'WP settings.', 'epicforms' ),
							'type'        => 'object',
							'readonly'    => true,
							'properties'  => [
								'permalink_structure' => [
									'description' => esc_html__( 'Permalink structure.', 'epicforms' ),
									'type'        => 'string',
								],
								// Add other WP settings properties here as needed.
							],
						],
						'__PLUGINS__'      => [
							'description' => esc_html__( 'List of Epic Forms Builder Add-ons.', 'epicforms' ),
							'type'        => 'array',
							'readonly'    => true,
						],
					],
				],
				[
					'title'      => 'error',
					'type'       => 'object',
					'properties' => [
						'code'    => [
							'description' => esc_html__( 'Response error code.', 'epicforms' ),
							'type'        => 'string',
							'readonly'    => true,
						],
						'message' => [
							'description' => esc_html__( 'Response error message.', 'epicforms' ),
							'type'        => 'string',
							'readonly'    => true,
						],
						'data'    => [
							'description' => esc_html__( 'Additional response data.', 'epicforms' ),
							'type'        => [ 'null', 'string', 'array', 'object' ],
							'readonly'    => true,
						],
					],
				],
			],
		];
	}
}
