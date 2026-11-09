import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import type { FileStoragePart } from '@epicformbuilder/common/types/addon'

export const LOCAL_STORAGE = 'local'

export interface StorageChoice {
  id: string
  label: string
}

/** The storage backends registered on the server (`local` first). */
export function storageChoices(): StorageChoice[] {
  const list = ( window as any )?.__EPICFORMBUILDER__?.__FILE_STORAGES__
  return Array.isArray( list ) && list.length > 0 ? list : [ { id: LOCAL_STORAGE, label: 'This website (private folder)' } ]
}

/** The storage a field is set to (`local` when unset). */
export const fieldStorage = ( field: { storage?: unknown } ): string =>
  'string' === typeof field?.storage && '' !== field.storage ? field.storage : LOCAL_STORAGE

/** The add-on's editor side of a storage backend, if it registered one. */
export const storagePart = ( id: string ): FileStoragePart | null => PluginsLoader.fileStorage?.( id ) ?? null

/** The largest upload the server accepts, in bytes (0 = unknown). */
export const serverMaxUpload = (): number => Number( ( window as any )?.__EPICFORMBUILDER__?.__MAX_UPLOAD__ ) || 0
