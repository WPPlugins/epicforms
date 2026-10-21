<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Symfony\Component\Uid\Uuid;

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-export.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-exports.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-submissions.php';
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-exports.php';

class Epicformbuilder_Handlers_REST_API_Form_Export_Realtime implements Epicformbuilder_REST_API_Handler {

	private const STATUS_PREPARING         = 'preparing';

	private const STATUS_EXPORTING         = 'exporting';

	private const STATUS_NOTHING_TO_EXPORT = 'nothing to export';

	private const STATUS_SAVING            = 'saving';

	private const STATUS_DONE              = 'done';

	private const MAX_TMP_FILE_MEMORY = 20 * 1024 * 1024;

	/* leading characters that make a spreadsheet treat a cell as a formula */
	private const FORMULA_TRIGGERS = [ '=', '+', '-', '@', "\t", "\r" ];

	private static Epicformbuilder_Repositories_Submissions $submission_repository;

	private static Epicformbuilder_Repositories_Forms $form_repository;

	private static Epicformbuilder_Repositories_Exports $export_repository;

	/**
	 * Real-time export handler callback.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return void
	 */
	public static function callback( WP_REST_Request $request ) {
		header( 'Content-Type: application/x-ndjson' );
		header( 'X-Accel-Buffering: no' );
		header( 'Cache-Control: no-cache' );

		$form_uid = $request->get_param( 'form' ) ?? '';
		$start    = DateTime::createFromFormat( 'Y-m-d', $request->get_param( 'start' ), new DateTimeZone( 'UTC' ) );
		$end      = DateTime::createFromFormat( 'Y-m-d', $request->get_param( 'end' ), new DateTimeZone( 'UTC' ) );

		$form_factory       = new Epicformbuilder_Factories_Form();
		$submission_factory = new Epicformbuilder_Factories_Submission();
		$export_factory     = new Epicformbuilder_Factories_Export();

		self::$export_repository     = new Epicformbuilder_Repositories_Exports();
		self::$form_repository       = new Epicformbuilder_Repositories_Forms( $form_factory );
		self::$submission_repository = new Epicformbuilder_Repositories_Submissions( $form_factory, $submission_factory );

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
			$export->items                 = $number_of_rows;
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

		die;
	}

	/**
	 * Returns /epicformbuilder/v1/config endpoint JSON schema
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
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
		$stream = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://output stream, not filesystem
		self::output_stream( $stream, $export_uid, self::STATUS_PREPARING, null );

		$total = self::$submission_repository->get_number_of_submissions_in_range( $form_uid, $start, $end );
		if ( 0 === $total ) {
			self::output_stream( $stream, $export_uid, self::STATUS_NOTHING_TO_EXPORT, 0 );
			return [ '', 0 ];
		}

		self::output_stream( $stream, $export_uid, self::STATUS_EXPORTING, 0.00 );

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

				$template[ $id ] = self::process_value( $data['component'], $data['value'] );
			}
			fputcsv( $export_stream, array_map( [ self::class, 'escape_csv_injection' ], array_values( $template ) ) );

			/* outputting progress status to the browser */
			$export_progress++;
			if ( 0 === $export_progress % 50 ) {
				self::output_stream( $stream, $export_uid, self::STATUS_EXPORTING, self::calculate_percents( $total, $export_progress ) );
			}
		}
		self::output_stream( $stream, $export_uid, self::STATUS_EXPORTING, 100.00 );

		rewind( $export_stream );

		self::output_stream( $stream, $export_uid, self::STATUS_SAVING, null );

		$filename = self::save_export_file( $export_stream );

		return [ $filename, $export_progress ];
	}

	/**
	 * Output stream to the browser
	 *
	 * @param resource   $stream Output stream.
	 * @param string     $export_uid Export UID.
	 * @param string     $status Status.
	 * @param float|null $progress Progress.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private static function output_stream( $stream, string $export_uid, string $status, ?float $progress ) {
		fwrite( // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- php://output stream
			$stream,
			json_encode(
				[
					'export_uid' => $export_uid,
					'status'   => $status,
					'progress' => $progress ?? null,
				],
				JSON_UNESCAPED_SLASHES
			) . "\n"
		);
		@ob_flush();
		flush();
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
