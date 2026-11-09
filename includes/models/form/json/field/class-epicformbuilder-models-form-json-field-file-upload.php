<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Class Json Field File Upload.
 *
 * @package Form\Fields
 */

/**
 * The File Upload field (component `File`).
 *
 * The limits here are what the server enforces on every upload (see
 * Epicformbuilder_Services_Upload_Rules); the browser's Uppy restrictions are
 * only a convenience. `storage` names the backend the field's files go to
 * (`local` = this site's private uploads folder, or one an add-on registered
 * through `epicforms_file_storage_backends`); `storage_settings` is that
 * backend's own settings bag, which core stores but never reads and never
 * sends to the public form.
 *
 * Named `..._File_Upload` rather than `..._File`: Epic Forms Pro before 1.3.0
 * declared a class of that name.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Models_Form_Json_Field_File_Upload extends Epicformbuilder_Models_Form_Json_Field {

	/**
	 * Whether more than one file may be uploaded.
	 *
	 * @var bool
	 */
	public bool $multiple = true;

	/**
	 * Maximum size of one file, in bytes (0 = no limit of the field's own).
	 *
	 * @var int
	 */
	public int $max_file_size = 10485760;

	/**
	 * Maximum size of all the field's files together, in bytes (0 = no limit).
	 *
	 * @var int
	 */
	public int $max_total_file_size = 104857600;

	/**
	 * Maximum number of files (a non-positive value counts as 1).
	 *
	 * @var int
	 */
	public int $max_number_of_files = 10;

	/**
	 * Minimum number of files once any is uploaded.
	 *
	 * @var int
	 */
	public int $min_number_of_files = 0;

	/**
	 * Allowed types in Uppy's format: `image/*`, `application/pdf` or `.pdf`.
	 * Empty = every type Epic Forms accepts.
	 *
	 * @var array
	 */
	public array $allowed_file_types = [];

	/**
	 * Backend the files are stored with.
	 *
	 * @var string
	 */
	public string $storage = 'local';

	/**
	 * The storage backend's own settings (an add-on's bucket connection, ...).
	 *
	 * @var array
	 */
	public array $storage_settings = [];

	/**
	 * Error shown when the field is required and empty.
	 *
	 * @var string
	 */
	public string $error_text_required = '';

	/**
	 * Error for "You can only upload X files".
	 *
	 * @var string
	 */
	public string $error_text_you_can_only_upload_x = '';

	/**
	 * Error for the combined size limit.
	 *
	 * @var string
	 */
	public string $error_text_aggregate_exceeds_size = '';

	/**
	 * Error for the per-file size limit.
	 *
	 * @var string
	 */
	public string $error_text_exceeds_size = '';

	/**
	 * Error for a type the field doesn't allow.
	 *
	 * @var string
	 */
	public string $error_text_you_can_only_upload_file_types = '';

	/**
	 * Error when no more files may be added.
	 *
	 * @var string
	 */
	public string $error_text_no_more_files_allowed = '';

	/**
	 * Error for the same file added twice.
	 *
	 * @var string
	 */
	public string $error_text_no_duplicates = '';

	/**
	 * How the chosen files are listed: 'list' or 'grid'.
	 *
	 * @var string
	 */
	public string $uploaded_files_view_type = 'list';

	/**
	 * Frontend application uses camelCase names.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return array_merge(
			parent::jsonSerialize(),
			[
				'multiple'                           => $this->multiple,
				'maxFileSize'                        => $this->max_file_size,
				'maxTotalFileSize'                   => $this->max_total_file_size,
				'maxNumberOfFiles'                   => $this->max_number_of_files,
				'minNumberOfFiles'                   => $this->min_number_of_files,
				'allowedFileTypes'                   => $this->allowed_file_types,
				'storage'                            => $this->storage,
				'storageSettings'                    => (object) $this->storage_settings,
				'errorTextRequired'                  => $this->error_text_required,
				'errorTextYouCanOnlyUploadX'         => $this->error_text_you_can_only_upload_x,
				'errorTextAggregateExceedsSize'      => $this->error_text_aggregate_exceeds_size,
				'errorTextExceedsSize'               => $this->error_text_exceeds_size,
				'errorTextYouCanOnlyUploadFileTypes' => $this->error_text_you_can_only_upload_file_types,
				'errorTextNoMoreFilesAllowed'        => $this->error_text_no_more_files_allowed,
				'errorTextNoDuplicates'              => $this->error_text_no_duplicates,
				'uploadedFilesViewType'              => $this->uploaded_files_view_type,
			]
		);
	}
}
