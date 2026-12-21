<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Handler for the File field's download link.
 *
 * @package Epicformbuilder
 */

require_once __DIR__ . '/../services/class-epicformbuilder-services-files.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-file-types.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';

/**
 * `admin-post.php?action=epicforms_file&entry=<uid>&field=<id>&file=<item id>`
 *
 * The only way an uploaded file leaves the site: administrators (who can
 * manage Epic Forms, `manage_options`) download it; everyone else is refused,
 * and a logged-out visitor is sent to the login screen first (so the link in
 * a notification email works). No nonce: the link only reads, and it must
 * keep working from an email days later.
 *
 * A backend with its own temporary link (a cloud bucket) is redirected to;
 * a local file is streamed as an attachment with `nosniff` and a sandboxing
 * Content-Security-Policy, so nothing in it can run in the site's origin.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Handlers_File_Download {

	/**
	 * Lifetime of a backend's temporary link, seconds.
	 *
	 * @var int
	 */
	public const LINK_TTL = 300;

	/**
	 * Capability needed to download.
	 *
	 * @var string
	 */
	public const CAPABILITY = 'manage_options';

	/**
	 * `admin_post_epicforms_file`.
	 *
	 * @return void
	 */
	public static function callback(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to download this file.', 'epicforms' ), '', [ 'response' => 403 ] );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only download for administrators; see the class comment.
		$found = self::resolve(
			isset( $_GET['entry'] ) ? sanitize_text_field( wp_unslash( $_GET['entry'] ) ) : '',
			isset( $_GET['field'] ) ? sanitize_text_field( wp_unslash( $_GET['field'] ) ) : '',
			isset( $_GET['file'] ) ? sanitize_text_field( wp_unslash( $_GET['file'] ) ) : ''
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( is_wp_error( $found ) ) {
			$data = $found->get_error_data();
			wp_die( esc_html( $found->get_error_message() ), '', [ 'response' => (int) ( $data['status'] ?? 404 ) ] );
		}

		if ( isset( $found['redirect'] ) ) {
			nocache_headers();
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the storage backend's own temporary link (another host by design), never a request value.
			wp_redirect( $found['redirect'], 302, 'Epic Forms' );
			exit;
		}

		nocache_headers();
		header( 'Content-Type: ' . $found['type'] );
		header( 'Content-Disposition: ' . Epicformbuilder_Services_File_Types::disposition( $found['name'] ) );
		header( 'Content-Length: ' . (string) filesize( $found['path'] ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: default-src 'none'; sandbox" );
		readfile( $found['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streaming the file to an administrator.
		exit;
	}

	/**
	 * `admin_post_nopriv_epicforms_file`: log in first, then come back.
	 *
	 * @return void
	 */
	public static function login(): void {
		$back = add_query_arg( self::query(), admin_url( 'admin-post.php' ) );

		wp_safe_redirect( wp_login_url( $back ) );
		exit;
	}

	/**
	 * Finds the file a link names.
	 *
	 * @param string $entry_uid Submission uid.
	 * @param string $field_id  Field id.
	 * @param string $item_id   Item id.
	 *
	 * @return array|WP_Error `[ 'redirect' => url ]` or `[ 'path', 'name', 'type' ]`.
	 */
	public static function resolve( string $entry_uid, string $field_id, string $item_id ) {
		// Entries belong to an owner: none to download for one nobody can tell (since 1.6.0).
		if ( ! Epicformbuilder_Owner::known() ) {
			return Epicformbuilder_Owner_REST::error();
		}

		// Made only when it's the answer: an `epicforms` error is logged when it is made.
		$missing = static function (): WP_Error {
			return new WP_Error( 'epicforms_file_not_found', __( 'This file is not available for download.', 'epicforms' ) );
		};

		if ( '' === $entry_uid || '' === $field_id || '' === $item_id ) {
			return $missing();
		}

		$found      = ( new Epicformbuilder_Repositories_Submissions( new Epicformbuilder_Factories_Form(), new Epicformbuilder_Factories_Submission() ) )->get( $entry_uid );
		$submission = $found['submission'] ?? null;
		$form       = $found['form'] ?? null;

		if ( ! ( $submission instanceof Epicformbuilder_Models_Submission ) || ! is_array( $submission->json ) || ! isset( Epicformbuilder_Services_Files::fields( $form )[ $field_id ] ) ) {
			return $missing();
		}

		if ( Epicformbuilder_Services_Submission_Lock::is_locked( $submission ) ) {
			return Epicformbuilder_Services_Submission_Lock::refusal();
		}

		$item = null;

		foreach ( Epicformbuilder_Services_Files::items( $submission->json[ $field_id ] ?? null ) as $candidate ) {
			if ( $candidate['id'] === $item_id ) {
				$item = $candidate;
				break;
			}
		}

		$where   = null === $item ? null : Epicformbuilder_Services_Files::locator( $submission->json, $field_id, $item_id );
		$backend = null === $where ? null : Epicformbuilder_Services_File_Storage::get( $where['storage'] );

		if ( null === $where ) {
			return $missing();
		}

		if ( null === $backend ) {
			// The file exists, but the storage it is kept in is gone (an add-on switched off).
			Epicformbuilder_Services_Logger::error(
				'epicforms_file_storage_unavailable',
				'A file was asked for from a storage that is not available.',
				[ 'storage' => $where['storage'] ]
			);

			return Epicformbuilder_Services_Logger::quiet_error( 'epicforms_file_not_found', __( 'This file is not available for download.', 'epicforms' ) );
		}

		$link = $backend->url( $where['locator'], self::LINK_TTL );

		if ( '' !== $link ) {
			return [ 'redirect' => $link ];
		}

		$path = $backend->get( $where['locator'] );

		if ( is_wp_error( $path ) ) {
			return $path;
		}

		$extension = strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) );

		return [
			'path' => $path,
			'name' => $item['name'],
			'type' => Epicformbuilder_Services_File_Types::content_type( $extension ),
		];
	}

	/**
	 * The link's own query, for the way back from the login screen.
	 *
	 * @return array
	 */
	private static function query(): array {
		$query = [ 'action' => Epicformbuilder_Services_Files::DOWNLOAD_ACTION ];

		foreach ( [ 'entry', 'field', 'file' ] as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only echoed back into the login redirect.
			$query[ $key ] = isset( $_GET[ $key ] ) ? rawurlencode( sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) : '';
		}

		return $query;
	}
}
