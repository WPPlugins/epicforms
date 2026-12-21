<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads an owner's log files back into entries.
 *
 * Takes the folder from the caller, so it never needs an owner itself.
 *
 * @since 1.7.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Log_Reader {

	/**
	 * Matches the header of one log line.
	 *
	 * @since 1.7.0
	 *
	 * @var string
	 */
	private const HEADER = '/^\[ (\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2} [+-]\d{2}:\d{2}) \] \[ (INFO|ERROR) \] \[ ([^\]]*) \]: (.*)$/';

	/**
	 * Returns the entries logged at or after $since, oldest first.
	 *
	 * @since 1.7.0
	 *
	 * @param string      $dir   Log folder.
	 * @param int         $since Unix time of the oldest entry wanted.
	 * @param string|null $level 'error' or 'info' to read only that level; lines of
	 *                           any other level, and their continuation lines, are
	 *                           skipped before they are parsed. Null reads all.
	 * @return array<int, array{time:int, level:string, versions:string, code:?string, message:string, context:array, raw:string}>
	 */
	public static function entries( string $dir, int $since, ?string $level = null ): array {
		$files = self::files( $dir, wp_date( 'Y-m-d', $since ) );
		$out   = [];
		$level = null === $level ? null : strtoupper( $level );

		foreach ( $files as $path ) {
			foreach ( self::read_file( $path, $since, $level ) as $entry ) {
				$out[] = $entry;
			}
		}

		return $out;
	}

	/**
	 * Lists the log files dated on or after $first_day, oldest first.
	 *
	 * Within a day the legacy file (Y-m-d.log) comes first, then the suffixed
	 * ones by modification time, then name.
	 *
	 * @since 1.7.0
	 *
	 * @param string $dir       Log folder.
	 * @param string $first_day Y-m-d.
	 * @return string[] Paths.
	 */
	private static function files( string $dir, string $first_day ): array {
		if ( '' === $dir || ! is_dir( $dir ) ) {
			return [];
		}
		$names = @scandir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- an unreadable folder just has no entries.
		if ( ! is_array( $names ) ) {
			return [];
		}

		$found = [];
		foreach ( $names as $name ) {
			if ( ! preg_match( '/^(\d{4}-\d{2}-\d{2})(?:-[0-9a-f]{12})?\.log$/', $name, $m ) || $m[1] < $first_day ) {
				continue;
			}
			$legacy = $m[0] === $m[1] . '.log';
			$mtime  = $legacy ? 0 : (int) @filemtime( rtrim( $dir, '/\\' ) . '/' . $name ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a vanished file sorts first.
			$found[ $name ] = [ $m[1], $legacy ? 0 : 1, $mtime, $name ];
		}
		uasort(
			$found,
			static function ( array $a, array $b ): int {
				return $a <=> $b;
			}
		);

		$paths = [];
		foreach ( array_keys( $found ) as $name ) {
			$paths[] = rtrim( $dir, '/\\' ) . '/' . $name;
		}
		return $paths;
	}

	/**
	 * Parses one file into entries.
	 *
	 * A line before $since, or of another level, is dropped as soon as its
	 * header is read, with the lines that continue it, unparsed. A blank
	 * line never continues an entry.
	 *
	 * @since 1.7.0
	 *
	 * @param string      $path  File path.
	 * @param int         $since Unix time of the oldest entry wanted.
	 * @param string|null $level Upper-case level to keep, or null for all.
	 * @return array[] Entries.
	 */
	private static function read_file( string $path, int $since, ?string $level = null ): array {
		if ( ! is_file( $path ) || ! is_readable( $path ) ) {
			return [];
		}

		try {
			$file = new SplFileObject( $path, 'r' );
		} catch ( Exception $e ) {
			return [];
		}
		$file->setFlags( SplFileObject::DROP_NEW_LINE );

		$entries = [];
		$last    = -1;
		$skip    = false;
		while ( ! $file->eof() ) {
			$line = $file->fgets();
			if ( ! is_string( $line ) ) {
				break;
			}
			$line = rtrim( $line, "\r\n" );
			if ( '' === trim( $line ) ) {
				continue;
			}

			$date = preg_match( self::HEADER, $line, $m ) ? DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s P', $m[1] ) : false;

			if ( false !== $date ) {
				// Too old or another level: drop it and the lines that continue it, unparsed.
				$skip = $date->getTimestamp() < $since || ( null !== $level && $m[2] !== $level );
				if ( $skip ) {
					continue;
				}

				$entries[] = self::entry( $line, $m, $date );
				$last      = count( $entries ) - 1;
				continue;
			}

			if ( $last >= 0 && ! $skip ) {
				$entries[ $last ]['raw']     .= "\n" . $line;
				$entries[ $last ]['message'] .= "\n" . $line;
			}
		}

		return $entries;
	}

	/**
	 * Builds an entry from a matched header line.
	 *
	 * @since 1.7.0
	 *
	 * @param string            $line The full line.
	 * @param string[]          $m    Regex matches.
	 * @param DateTimeImmutable $date The line's time.
	 * @return array
	 */
	private static function entry( string $line, array $m, DateTimeImmutable $date ): array {
		$level   = strtolower( $m[2] );
		$body    = $m[4];
		$code    = null;
		$message = $body;
		$context = [];

		if ( 'error' === $level ) {
			$data = json_decode( $body, true );
			if ( is_array( $data ) && isset( $data['code'] ) && is_string( $data['code'] ) ) {
				$code    = $data['code'];
				$message = isset( $data['message'] ) && is_scalar( $data['message'] ) ? (string) $data['message'] : '';
				$context = isset( $data['context'] ) && is_array( $data['context'] ) ? $data['context'] : [];
			}
		}

		return [
			'time'     => $date->getTimestamp(),
			'level'    => $level,
			'versions' => $m[3],
			'code'     => $code,
			'message'  => $message,
			'context'  => $context,
			'raw'      => $line,
		];
	}
}
