import { fieldStorage, storageChoices, storagePart } from './storage'

// Blocks Publish while a File field can't work as configured: a minimum
// file count above the maximum the server accepts (nothing could satisfy
// it), a storage backend that isn't available any more (its add-on is off),
// or a backend whose own settings are incomplete (the add-on says so).
interface FileFieldJson {
  component?: string
  label?: string
  multiple?: boolean
  minNumberOfFiles?: number
  maxNumberOfFiles?: number
  storage?: string
  [ key: string ]: unknown
}

const fileFields = ( form: any ): FileFieldJson[] =>
  ( form?.steps ?? [] ).flatMap( ( step: any ) => step?.fields ?? [] ).filter( ( f: any ) => 'File' === f?.component )

/** The most files a field accepts, as the server reads it. */
export const maxFiles = ( field: FileFieldJson ): number =>
  false === field.multiple ? 1 : Math.max( 1, Number( field.maxNumberOfFiles ) || 0 )

export default function validate( form: unknown ): string | null {
  const available = new Set( storageChoices().map( s => s.id ) )

  for ( const field of fileFields( form ) ) {
    const name = field.label || 'File Upload'
    const min = Number( field.minNumberOfFiles ) || 0

    if ( min > maxFiles( field ) ) {
      return `${ name }: the minimum number of files is higher than the maximum.`
    }

    const storage = fieldStorage( field )

    if ( ! available.has( storage ) ) {
      return `${ name }: its file storage isn’t available any more. Choose another storage in the field’s settings.`
    }

    const own = storagePart( storage )?.validate

    if ( own ) {
      const message = own( field, form )
      if ( message ) return message
    }
  }

  return null
}
