<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-epicformbuilder-services-file-storage.php';
require_once __DIR__ . '/class-epicformbuilder-services-submission-merge.php';
require_once __DIR__ . '/class-epicformbuilder-services-upload-rules.php';
require_once __DIR__ . '/class-epicformbuilder-services-logger.php';

/**
 * The File field's stored uploads, once they belong to a submission.
 *
 * A File field's value is a list of items `{ id, name, size, type }`; where
 * each file lives is recorded separately, in the submission's sidecar
 * (`Epicformbuilder_Services_Submission_Merge::META_KEY`), as
 * `[ field id ][ item id ] => { storage, locator }`. This class turns those
 * into download links, deletes the files through their storage backend, and
 * plugs into the spam purge, the pending-values release and the public
 * form payload.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_Files {

	/**
	 * The download link's admin-post.php action.
	 *
	 * @var string
	 */
	public const DOWNLOAD_ACTION = 'epicforms_file';

	/**
	 * A field value as a list of items with an id.
	 *
	 * @param mixed $value Stored File field value.
	 *
	 * @return array<int, array{id: string, name: string, size: int, type: string}>
	 */
	public static function items( $value ): array {
		if ( ! is_array( $value ) ) {
			return [];
		}

		$out = [];

		foreach ( $value as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['id'] ) || ! is_scalar( $item['id'] ) || '' === (string) $item['id'] ) {
				continue;
			}

			$out[] = [
				'id'   => (string) $item['id'],
				'name' => isset( $item['name'] ) && is_scalar( $item['name'] ) && '' !== (string) $item['name'] ? (string) $item['name'] : (string) $item['id'],
				'size' => isset( $item['size'] ) ? (int) $item['size'] : 0,
				'type' => isset( $item['type'] ) && is_string( $item['type'] ) ? $item['type'] : '',
			];
		}

		return $out;
	}

	/**
	 * The File fields of a form, by id.
	 *
	 * @param mixed $form Form model.
	 *
	 * @return array<string, object>
	 */
	public static function fields( $form ): array {
		$out = [];

		foreach ( isset( $form->json->steps ) ? (array) $form->json->steps : [] as $step ) {
			foreach ( isset( $step->fields ) ? (array) $step->fields : [] as $field ) {
				if ( Epicformbuilder_Services_Upload_Rules::is_upload_field( $field ) ) {
					$out[ (string) $field->id ] = $field;
				}
			}
		}

		return $out;
	}

	/**
	 * Where one item is stored, from the submission's sidecar.
	 *
	 * @param array  $json     Submission json.
	 * @param string $field_id Field id.
	 * @param string $item_id  Item id.
	 *
	 * @return array{storage: string, locator: array}|null
	 */
	public static function locator( array $json, string $field_id, string $item_id ): ?array {
		$entry = $json[ Epicformbuilder_Services_Submission_Merge::META_KEY ][ $field_id ][ $item_id ] ?? null;

		if ( ! is_array( $entry ) || ! isset( $entry['storage'], $entry['locator'] ) || ! is_string( $entry['storage'] ) || ! is_array( $entry['locator'] ) ) {
			return null;
		}

		return [
			'storage' => $entry['storage'],
			'locator' => $entry['locator'],
		];
	}

	/**
	 * The administrators' download link for one item. Works from emails too:
	 * it carries no nonce (it only reads), asks a logged-out visitor to log
	 * in, and refuses anyone who can't manage Epic Forms.
	 *
	 * @param string $submission_uid Submission uid.
	 * @param string $field_id       Field id.
	 * @param string $item_id        Item id.
	 *
	 * @return string Raw URL (escape at output).
	 */
	public static function download_url( string $submission_uid, string $field_id, string $item_id ): string {
		return add_query_arg(
			[
				'action' => self::DOWNLOAD_ACTION,
				'entry'  => rawurlencode( $submission_uid ),
				'field'  => rawurlencode( $field_id ),
				'file'   => rawurlencode( $item_id ),
			],
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * A field's items with their download link, for the entry view.
	 *
	 * @param mixed  $value          Stored value.
	 * @param string $submission_uid Submission uid.
	 * @param string $field_id       Field id.
	 *
	 * @return array
	 */
	public static function with_links( $value, string $submission_uid, string $field_id ): array {
		return array_map(
			static function ( array $item ) use ( $submission_uid, $field_id ) {
				$item['link'] = self::download_url( $submission_uid, $field_id, $item['id'] );

				return $item;
			},
			self::items( $value )
		);
	}

	/**
	 * Links for sending out of the site (a spreadsheet, an automation): the
	 * backend's own temporary link where it has one, else the administrators'
	 * download link.
	 *
	 * @param Epicformbuilder_Models_Submission $submission Submission.
	 * @param string                            $field_id   Field id.
	 * @param int                               $expires    Lifetime of a backend link, seconds.
	 *
	 * @return string[]
	 */
	public static function share_links( $submission, string $field_id, int $expires = WEEK_IN_SECONDS ): array {
		$json  = is_array( $submission->json ?? null ) ? $submission->json : [];
		$links = [];

		foreach ( self::items( $json[ $field_id ] ?? null ) as $item ) {
			$found   = self::locator( $json, $field_id, $item['id'] );
			$backend = null === $found ? null : Epicformbuilder_Services_File_Storage::get( $found['storage'] );
			$link    = null === $backend ? '' : self::safe_call( static fn() => $backend->url( $found['locator'], $expires ), '' );

			$links[] = is_string( $link ) && '' !== $link ? $link : self::download_url( (string) $submission->uid, $field_id, $item['id'] );
		}

		return $links;
	}

	/**
	 * A field's files for a notification email: one escaped link per line.
	 *
	 * @param mixed  $value          Stored value.
	 * @param string $submission_uid Submission uid.
	 * @param string $field_id       Field id.
	 *
	 * @return string HTML.
	 */
	public static function email_html( $value, string $submission_uid, string $field_id ): string {
		$out = [];

		foreach ( self::items( $value ) as $item ) {
			$out[] = '' === $submission_uid
				? esc_html( $item['name'] )
				: '<a href="' . esc_url( self::download_url( $submission_uid, $field_id, $item['id'] ) ) . '">' . esc_html( $item['name'] ) . '</a>';
		}

		return implode( '<br>', $out );
	}

	/**
	 * A field's files as plain text, `name (link)` joined by `, ` (CSV
	 * export, instant alerts).
	 *
	 * @param mixed  $value          Stored value.
	 * @param string $submission_uid Submission uid ('' = names only).
	 * @param string $field_id       Field id.
	 *
	 * @return string
	 */
	public static function text( $value, string $submission_uid, string $field_id ): string {
		$out = [];

		foreach ( self::items( $value ) as $item ) {
			$out[] = '' === $submission_uid
				? $item['name']
				: $item['name'] . ' (' . self::download_url( $submission_uid, $field_id, $item['id'] ) . ')';
		}

		return implode( ', ', $out );
	}

	/**
	 * Deletes one field's files and says which could not be deleted.
	 *
	 * An item whose locator is missing, or whose backend isn't registered any
	 * more (its add-on was switched off), can't be deleted and is reported.
	 *
	 * @param array  $json     Submission json (with its sidecar).
	 * @param string $field_id Field id.
	 *
	 * @return string[] Names of the files still stored.
	 */
	public static function delete_field_files( array $json, string $field_id ): array {
		$kept = [];
		$raw  = $json[ $field_id ] ?? null;

		// Anything in the value that isn't a File item can't be located, so it
		// counts as still stored rather than silently forgotten.
		foreach ( is_array( $raw ) ? $raw : [] as $entry ) {
			if ( is_array( $entry ) && ( ! isset( $entry['id'] ) || ! is_scalar( $entry['id'] ) || '' === (string) $entry['id'] ) ) {
				$kept[] = isset( $entry['name'] ) && is_string( $entry['name'] ) && '' !== $entry['name'] ? $entry['name'] : __( 'unknown file', 'epicforms' );
			}
		}

		foreach ( self::items( $raw ) as $item ) {
			$found   = self::locator( $json, $field_id, $item['id'] );
			$backend = null === $found ? null : Epicformbuilder_Services_File_Storage::get( $found['storage'] );
			$gone    = null !== $backend && true === self::safe_call( static fn() => $backend->delete( $found['locator'] ), false );

			if ( ! $gone ) {
				$kept[] = $item['name'];
			}
		}

		return $kept;
	}

	/**
	 * Deletes every File field's files of a submission.
	 *
	 * @param mixed $submission Submission (its json still holds the sidecar).
	 * @param mixed $form       Form at the submission's revision.
	 *
	 * @return array<string, string[]> field id => names still stored (only fields with leftovers).
	 */
	public static function delete_submission_files( $submission, $form ): array {
		$json = isset( $submission->json ) && is_array( $submission->json ) ? $submission->json : [];
		$kept = [];

		foreach ( array_keys( self::fields( $form ) ) as $field_id ) {
			if ( empty( $json[ $field_id ] ) ) {
				continue;
			}

			$left = self::delete_field_files( $json, (string) $field_id );

			if ( [] !== $left ) {
				$kept[ (string) $field_id ] = $left;
			}
		}

		return $kept;
	}

	/**
	 * `epicforms_submission_files_kept` (priority 5): deletes the File
	 * fields' files of a spam entry that is about to be deleted for good,
	 * and leaves only what could not be deleted.
	 *
	 * @param mixed $kept       field_id => file names still stored.
	 * @param mixed $submission Submission.
	 * @param mixed $form       Form at the submission's revision.
	 *
	 * @return array
	 */
	public static function files_kept( $kept, $submission, $form ): array {
		$kept   = is_array( $kept ) ? $kept : [];
		$json   = isset( $submission->json ) && is_array( $submission->json ) ? $submission->json : [];
		$fields = self::fields( $form );

		foreach ( array_keys( $kept ) as $field_id ) {
			if ( ! isset( $fields[ (string) $field_id ] ) ) {
				continue;
			}

			$left = self::delete_field_files( $json, (string) $field_id );

			if ( [] === $left ) {
				unset( $kept[ $field_id ] );
			} else {
				$kept[ $field_id ] = $left;
			}
		}

		return $kept;
	}

	/**
	 * `epicforms_pending_values_released`: deletes the files of uploads that
	 * will not reach a submission (removed by the visitor, refused after the
	 * fact, or abandoned and purged).
	 *
	 * @param mixed $items Released items (`field_id`, `item_key`, `value`, `meta`).
	 *
	 * @return void
	 */
	public static function released( $items ): void {
		foreach ( is_array( $items ) ? $items : [] as $item ) {
			$meta = is_array( $item ) && isset( $item['meta'] ) && is_array( $item['meta'] ) ? $item['meta'] : [];

			if ( Epicformbuilder_Models_Form_Json_Field::TYPE_FILE !== ( $meta['component'] ?? null )
				|| ! isset( $meta['storage'], $meta['locator'] ) || ! is_string( $meta['storage'] ) || ! is_array( $meta['locator'] ) ) {
				continue;
			}

			$backend = Epicformbuilder_Services_File_Storage::get( $meta['storage'] );
			$locator = $meta['locator'];

			if ( null === $backend || true !== self::safe_call( static fn() => $backend->delete( $locator ), false ) ) {
				Epicformbuilder_Services_Logger::error(
					'epicforms_file_storage_failed',
					sprintf( 'An uploaded file of a removed or abandoned upload could not be deleted (storage: %s).', $meta['storage'] ),
					[ 'storage' => $meta['storage'] ]
				);
			}
		}
	}

	/**
	 * A File field as the public form gets it: without its storage backend or
	 * that backend's settings (the browser only needs the form and field ids).
	 *
	 * @param array $field Field data.
	 *
	 * @return array
	 */
	public static function for_public( array $field ): array {
		if ( Epicformbuilder_Models_Form_Json_Field::TYPE_FILE !== ( $field['component'] ?? null ) ) {
			return $field;
		}

		unset( $field['storage'], $field['storageSettings'] );

		return $field;
	}

	/**
	 * Calls a backend without letting it break the caller.
	 *
	 * @param callable $call     The call.
	 * @param mixed    $fallback Result when it throws.
	 *
	 * @return mixed
	 */
	private static function safe_call( callable $call, $fallback ) {
		try {
			return $call();
		} catch ( Throwable $e ) {
			Epicformbuilder_Services_Logger::error(
				'epicforms_file_storage_failed',
				sprintf( 'A file storage backend failed: %s', get_class( $e ) ),
				[ 'exception' => get_class( $e ) ]
			);

			return $fallback;
		}
	}
}
