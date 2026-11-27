<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Symfony\Component\Uid\Uuid;

require_once __DIR__ . '/class-epicformbuilder-services-files.php';
require_once __DIR__ . '/class-epicformbuilder-services-uploads.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-export.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-submission.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-exports.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';

/**
 * Writes a form's submissions in a date range to a CSV file in the private
 * uploads folder and records the export job (wp_epicforms_exports). The
 * dashboard's export (REST, with live progress) and the Abilities API both
 * run it.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_Export {

	public const STATUS_PREPARING         = 'preparing';

	public const STATUS_EXPORTING         = 'exporting';

	public const STATUS_NOTHING_TO_EXPORT = 'nothing to export';

	public const STATUS_SAVING            = 'saving';

	public const STATUS_DONE              = 'done';

	private const MAX_TMP_FILE_MEMORY = 20 * 1024 * 1024;

	/* leading characters that make a spreadsheet treat a cell as a formula */
	private const FORMULA_TRIGGERS = [ '=', '+', '-', '@', "\t", "\r" ];

	/**
	 * Submissions of the export being run.
	 *
	 * @var Epicformbuilder_Repositories_Submissions
	 */
	private static Epicformbuilder_Repositories_Submissions $submission_repository;

	/**
	 * Form revisions of the export being run.
	 *
	 * @var Epicformbuilder_Repositories_Forms
	 */
	private static Epicformbuilder_Repositories_Forms $form_repository;

	/**
	 * Export jobs.
	 *
	 * @var Epicformbuilder_Repositories_Exports
	 */
	private static Epicformbuilder_Repositories_Exports $export_repository;

	/**
	 * Progress listener of the export being run.
	 *
	 * @var callable
	 */
	private static $progress;

	/**
	 * Runs one export now.
	 *
	 * @param string        $form_uid Form UID.
	 * @param DateTime      $start    First day (UTC).
	 * @param DateTime      $end      Last day (UTC).
	 * @param callable|null $progress Told how it goes: ( string $export_uid, string $status, ?float $percent ).
	 *
	 * @return Epicformbuilder_Models_Export The job: finished, failed, or with no items (nothing to
	 *                                       export, and then no job is kept).
	 * @throws Exception If a date cannot be created.
	 */
	public static function run( string $form_uid, DateTime $start, DateTime $end, ?callable $progress = null ): Epicformbuilder_Models_Export {
		$form_factory       = new Epicformbuilder_Factories_Form();
		$submission_factory = new Epicformbuilder_Factories_Submission();
		$export_factory     = new Epicformbuilder_Factories_Export();

		self::$export_repository     = new Epicformbuilder_Repositories_Exports();
		self::$form_repository       = new Epicformbuilder_Repositories_Forms( $form_factory );
		self::$submission_repository = new Epicformbuilder_Repositories_Submissions( $form_factory, $submission_factory );
		self::$progress              = $progress ?? static function () {};

		// The file holds whole days (the repositories read first-day 00:00:00
		// to last-day 23:59:59), so the stored job must say the same: a
		// privacy erasure finds the files to delete by this range. Callers
		// may pass any time of day.
		$start = ( clone $start )->setTime( 0, 0, 0 );
		$end   = ( clone $end )->setTime( 23, 59, 59 );

		$export = $export_factory->create(
			Uuid::v4()->toRfc4122(),
			$form_uid,
			$start,
			$end,
			null,
			0,
			Epicformbuilder_Models_Export::STATUS_STARTED,
			new DateTime( 'now', new DateTimeZone( 'UTC' ) )
		);
		self::$export_repository->upsert( $export );

		try {
			[ $filename, $number_of_rows ] = self::export( $export->uid, $form_uid, $start, $end );
			$export->file                  = $filename;
			$export->items                 = (int) $number_of_rows;
			$export->status                = Epicformbuilder_Models_Export::STATUS_FINISHED;
		} catch ( Exception $e ) {
			$export->status = Epicformbuilder_Models_Export::STATUS_FAILED;
		} finally {
			$export->finished_utc = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
			if ( 0 === $export->items ) {
				/* if nothing to export, we just remove the export */
				self::$export_repository->delete( $export->uid );
			} else {
				self::$export_repository->upsert( $export );
			}
		}

		return $export;
	}

	/**
	 * Get export file column titles
	 *
	 * @since 1.0.0
	 *
	 * @param string   $form_uid Form UID.
	 * @param DateTime $start Start date.
	 * @param DateTime $end End date.
	 * @return array Columns.
	 */
	private static function get_export_file_column_titles( string $form_uid, DateTime $start, DateTime $end ): array {
		$form_revisions  = self::$form_repository->get_form_revisions_by_submissions_in_range( $form_uid, $start, $end );

		$columns = [];

		foreach ( $form_revisions as $fields ) {
			foreach ( $fields as $id => $data ) {

				/* we skip layout components, e.g. Blank, Title, Sub Title, Submit, ReCaptcha, etc. */
				if ( in_array( $data['component'], Epicformbuilder_Models_Form_Json_Field::LAYOUT_FIELDS ) ) {
					continue;
				}

				if ( ! isset( $columns[ $id ] ) ) {
					$columns[ $id ] = [];
				}

				if ( ! in_array( $data['label'], $columns[ $id ] ) ) {
					$columns[ $id ][] = $data['label'];
				}
			}
		}
		return $columns;
	}

	/**
	 * Export submissions to a file
	 *
	 * @param string   $export_uid Export UID.
	 * @param string   $form_uid Form UID.
	 * @param DateTime $start Start date.
	 * @param DateTime $end End date.
	 *
	 * @return array [filename, number of rows]
	 * @throws Exception Exception.
	 * @since 1.0.0
	 */
	private static function export( string $export_uid, string $form_uid, DateTime $start, DateTime $end ): array {
		self::tell( $export_uid, self::STATUS_PREPARING, null );

		$total = self::$submission_repository->get_number_of_submissions_in_range( $form_uid, $start, $end );
		if ( 0 === $total ) {
			self::tell( $export_uid, self::STATUS_NOTHING_TO_EXPORT, 0 );
			return [ '', 0 ];
		}

		self::tell( $export_uid, self::STATUS_EXPORTING, 0.00 );

		$export_stream   = '';
		$export_progress = 0.00;

		$columns = self::get_export_file_column_titles( $form_uid, $start, $end );

		foreach ( self::$submission_repository->get_by_form_in_range( $form_uid, $start, $end ) as $submission ) {
			if ( ! $export_stream ) {
				$export_stream = fopen( 'php://temp/maxmemory:' . ( self::MAX_TMP_FILE_MEMORY ), 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://temp stream, not filesystem
				$titles = array_map( fn( $c ) => implode( ' / ', array_unique( $c ) ), $columns );
				fputcsv( $export_stream, array_map( [ self::class, 'escape_csv_injection' ], $titles ) );
			}

			/* write file row */
			$template = array_fill_keys( array_keys( $columns ), '' );
			foreach ( $submission as $id => $data ) {
				/* a field without a column would widen the row and shift every value out of its column */
				if ( ! array_key_exists( $id, $template ) ) {
					continue;
				}

				$template[ $id ] = Epicformbuilder_Models_Form_Json_Field::TYPE_FILE === $data['component']
					// Each file's name and the administrators' download link (since 1.2.0).
					? Epicformbuilder_Services_Files::text( $data['value'], (string) ( $data['submission'] ?? '' ), (string) $id )
					: self::process_value( $data['component'], $data['value'] );
			}
			fputcsv( $export_stream, array_map( [ self::class, 'escape_csv_injection' ], array_values( $template ) ) );

			/* telling the listener how far it got */
			$export_progress++;
			if ( 0 === $export_progress % 50 ) {
				self::tell( $export_uid, self::STATUS_EXPORTING, self::calculate_percents( $total, $export_progress ) );
			}
		}
		self::tell( $export_uid, self::STATUS_EXPORTING, 100.00 );

		rewind( $export_stream );

		self::tell( $export_uid, self::STATUS_SAVING, null );

		$filename = self::save_export_file( $export_stream );

		return [ $filename, $export_progress ];
	}

	/**
	 * Tells the progress listener how the export goes.
	 *
	 * @param string     $export_uid Export UID.
	 * @param string     $status     Status.
	 * @param float|null $progress   Percent done.
	 *
	 * @return void
	 */
	private static function tell( string $export_uid, string $status, ?float $progress ): void {
		( self::$progress )( $export_uid, $status, $progress );
	}

	/**
	 * Save export file and return download URL.
	 *
	 * @since 1.0.0
	 *
	 * @param resource $export_stream Export stream.
	 * @return string File download URL.
	 */
	private static function save_export_file( $export_stream ): string {
		if ( ! $export_stream ) {
			return '';
		}

		Epicformbuilder_Services_Uploads::ensure_protected();

		$export_dir = Epicformbuilder_Services_Uploads::base_dir() . 'exports';

		// The random suffix keeps the export unguessable on servers that ignore
		// .htaccess, since a submission export may hold personal data.
		$filename  = 'export-' . time() . '-' . wp_generate_password( 20, false ) . '.csv';
		$file_path = "{$export_dir}/{$filename}";
		if ( file_put_contents( $file_path, stream_get_contents( $export_stream ) ) ) {
			return "{$filename}";
		}

		return '';
	}

	/**
	 * Process value
	 *
	 * @since 1.0.0
	 *
	 * @param string $component Component.
	 * @param mixed  $value Value.
	 * @return string Processed value.
	 */
	private static function process_value( string $component, $value ) {
		if ( empty( $value ) ) {
			return '';
		}

		/**
		 * Filters a submission value before it is written to a CSV export cell.
		 * Add-ons format their own component values here.
		 *
		 * @since 1.0.0
		 *
		 * @param mixed  $value     Stored value.
		 * @param string $component Component name.
		 */
		$value = apply_filters( 'epicforms_export_field_value', $value, $component );

		return is_array( $value ) ? implode( ' / ', $value ) : $value;
	}

	/**
	 * Neutralise spreadsheet formulas in an exported cell value.
	 *
	 * Submitted values reach the CSV untouched, so a value such as
	 * `=cmd|'/c calc'!A1` is executed by Excel when the export is opened.
	 * Prefixing a single quote makes the spreadsheet treat the cell as text;
	 * Excel consumes that quote on import, so the cell still reads as the
	 * value that was submitted.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Cell value.
	 * @return string Escaped cell value.
	 */
	private static function escape_csv_injection( $value ): string {
		$value = (string) $value;

		if ( '' === $value || ! in_array( $value[0], self::FORMULA_TRIGGERS, true ) ) {
			return $value;
		}

		/* a value that is only a number carries no payload, keep it numeric in the spreadsheet */
		if ( is_numeric( $value ) ) {
			return $value;
		}

		return "'" . $value;
	}

	/**
	 * Calculate percents
	 *
	 * @since 1.0.0
	 *
	 * @param int $total Total.
	 * @param int $exported Exported.
	 * @return float Percents.
	 */
	private static function calculate_percents( int $total, int $exported ): float {
		return round( ( $exported * 100 ) / $total, 2 );
	}
}
