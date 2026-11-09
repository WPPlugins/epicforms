<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A place the File field's uploads can be stored.
 *
 * Core ships one backend, `local` (Epicformbuilder_File_Storage_Local: a
 * private folder in this site's uploads directory). An add-on adds others
 * (a cloud bucket, ...) through the `epicforms_file_storage_backends` filter;
 * a form owner then picks one per File field (its Storage setting).
 *
 * Core does every check before a backend sees a file: the submission token,
 * rate limits, the field's limits, the file type (sniffed from the bytes)
 * and its size. A backend only stores, finds and deletes, and describes each
 * stored file with a locator: a small JSON-serialisable array of its own
 * choosing (a relative path, a bucket and key, ...). Core records the
 * locator next to the submission and hands it back to get(), url() and
 * delete(); it never interprets it.
 *
 * A backend's per-field settings live in the field's `storageSettings`
 * object, which core stores with the form, never reads, and never sends to
 * the public form. Secrets belong in the add-on's own encrypted storage,
 * referenced from there by id.
 *
 * Messages in returned WP_Errors may reach the visitor (put()) or the
 * administrator (get()): keep them fixed and free of secrets, bucket names
 * or provider text.
 *
 * @since 1.2.0
 */
abstract class Epicformbuilder_File_Storage {

	/**
	 * Stable id stored in the field's `storage` setting and in each file's
	 * locator record, e.g. `local`. Lowercase letters, digits, `-` and `_`.
	 *
	 * @return string
	 */
	abstract public function id(): string;

	/**
	 * Name shown in the field's Storage setting, e.g. "This website".
	 *
	 * @return string
	 */
	abstract public function label(): string;

	/**
	 * Stores one uploaded file.
	 *
	 * @param string                                 $path  Readable local file to store (core removes it afterwards).
	 * @param array                                  $file  `name` (the generated stored name, `<uuid>.<ext>`), `display_name`
	 *                                                      (the visitor's file name, plain text), `type` (content type), `size`
	 *                                                      (bytes), `form` (form uid), `field` (field id).
	 * @param Epicformbuilder_Models_Form_Json_Field $field The File field (its `storage_settings` are this backend's).
	 *
	 * @return array|WP_Error The locator, or an error (its message may reach the visitor).
	 */
	abstract public function put( string $path, array $file, $field );

	/**
	 * Deletes a stored file. Must be idempotent: a file that is already gone
	 * counts as deleted.
	 *
	 * @param array $locator Locator put() returned.
	 *
	 * @return bool Whether the file is gone.
	 */
	abstract public function delete( array $locator ): bool;

	/**
	 * A direct, temporary link to the file (a presigned URL), or `''` when
	 * the backend has none; core then streams the file from get().
	 *
	 * Only ever handed to an administrator who asked for the file (or, with a
	 * longer lifetime, to an add-on that sends links out of the site, such as
	 * a spreadsheet export), never shown to visitors.
	 *
	 * @param array $locator Locator put() returned.
	 * @param int   $expires Lifetime in seconds.
	 *
	 * @return string
	 */
	public function url( array $locator, int $expires ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- a backend without direct links.
		return '';
	}

	/**
	 * The file as a readable local path, for core to stream to an
	 * administrator when url() gives no link.
	 *
	 * @param array $locator Locator put() returned.
	 *
	 * @return string|WP_Error Absolute path.
	 */
	public function get( array $locator ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- a backend that can't stream.
		return new WP_Error( 'epicforms_file_unavailable', __( 'This file is not available for download.', 'epicforms' ) );
	}
}
