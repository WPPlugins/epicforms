<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../storage/class-epicformbuilder-file-storage.php';
require_once __DIR__ . '/../storage/class-epicformbuilder-file-storage-local.php';

/**
 * The storage backends a File field can use.
 *
 * @since 1.2.0
 */
class Epicformbuilder_Services_File_Storage {

	/**
	 * Every registered backend, `local` first.
	 *
	 * @return array<string, Epicformbuilder_File_Storage> id => backend.
	 */
	public static function backends(): array {
		$local = new Epicformbuilder_File_Storage_Local();

		/**
		 * Filters the storage backends a File field can store its uploads with.
		 *
		 * Add each backend as `id => Epicformbuilder_File_Storage` instance; the
		 * array key must be the backend's own id(). Core's `local` backend (a
		 * private folder on this site) is always first and can't be replaced.
		 * A form owner picks a backend per field in its Storage setting; a
		 * field whose backend isn't registered any more refuses uploads
		 * instead of storing them somewhere else.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, Epicformbuilder_File_Storage> $backends id => backend.
		 */
		$filtered = apply_filters( 'epicforms_file_storage_backends', [ $local->id() => $local ] );
		$backends = [ $local->id() => $local ];

		foreach ( is_array( $filtered ) ? $filtered : [] as $id => $backend ) {
			if ( ! ( $backend instanceof Epicformbuilder_File_Storage ) || ! is_string( $id )
				|| $id !== $backend->id() || isset( $backends[ $id ] ) || 1 !== preg_match( '/^[a-z0-9_-]{1,40}$/D', $id ) ) {
				continue;
			}

			$backends[ $id ] = $backend;
		}

		return $backends;
	}

	/**
	 * One backend, or null when none is registered under that id.
	 *
	 * @param string $id Backend id.
	 *
	 * @return Epicformbuilder_File_Storage|null
	 */
	public static function get( string $id ): ?Epicformbuilder_File_Storage {
		return self::backends()[ $id ] ?? null;
	}

	/**
	 * The backend id a field is set to (`local` when unset).
	 *
	 * @param mixed $field File field.
	 *
	 * @return string
	 */
	public static function field_storage( $field ): string {
		$id = is_object( $field ) && isset( $field->storage ) && is_string( $field->storage ) ? $field->storage : '';

		return '' === $id ? Epicformbuilder_File_Storage_Local::ID : $id;
	}

	/**
	 * The backend a field stores its uploads with, or null when it isn't
	 * registered (an add-on was switched off).
	 *
	 * @param mixed $field File field.
	 *
	 * @return Epicformbuilder_File_Storage|null
	 */
	public static function for_field( $field ): ?Epicformbuilder_File_Storage {
		return self::get( self::field_storage( $field ) );
	}

	/**
	 * The backends for the editor's Storage setting.
	 *
	 * @return array<int, array{id: string, label: string}>
	 */
	public static function choices(): array {
		$out = [];

		foreach ( self::backends() as $id => $backend ) {
			$out[] = [
				'id'    => $id,
				'label' => $backend->label(),
			];
		}

		return $out;
	}
}
