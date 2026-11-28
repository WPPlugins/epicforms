// REST calls of the public File field (core routes, since 1.2.0). Every call
// carries the form load's submission token; the server records each upload
// against it and the submission later keeps only what it recorded.

import { addOnHeaders } from '@epicformbuilder/common/services/requestHeaders'

export const TOKEN_HEADER = 'X-Epicforms-Submission'

export const UPLOAD_FAILED = 'The file could not be uploaded. Please try again.'

/** An Error that remembers the HTTP status of a refused request. */
export class UploadRequestError extends Error {
  status: number

  constructor( message: string, status: number ) {
    super( message )
    this.name = 'UploadRequestError'
    this.status = status
  }
}

function routeUrl( name: string, form: string, field: string ): string {
  const router = ( window as any ).__EPICFORMBUILDER__?.__ROUTER__
  const wpApi = ( window as any ).__EPICFORMBUILDER__?.__WP_API__

  return router.urlFor( wpApi.root, name, { form, field }, {} )
}

/** `…/public/form/{form}/field/{field}/upload` */
export const uploadUrl = ( form: string, field: string ): string => routeUrl( 'api.public.form.file.upload', form, field )

/** `…/public/form/{form}/field/{field}/remove` */
export const removeUrl = ( form: string, field: string ): string => routeUrl( 'api.public.form.file.remove', form, field )

/** The `message` of a WP_Error JSON body, or null. */
export function messageOf( text: string ): string | null {
  try {
    const body = JSON.parse( text )
    return body && 'string' === typeof body.message && '' !== body.message ? body.message : null
  } catch {
    return null
  }
}

/**
 * Tells the server the visitor removed an uploaded file, so its record is
 * dropped (freeing the count and size slot) and the file deleted.
 * Fire-and-forget: a failure only means the file waits for the hourly purge.
 */
export function removeFile( form: string, field: string, token: string, id: string ): void {
  if ( ! id ) return

  window.fetch( removeUrl( form, field ), {
    method: 'POST',
    credentials: 'same-origin',
    headers: { ...addOnHeaders(), Accept: 'application/json', 'Content-Type': 'application/json', [ TOKEN_HEADER ]: token },
    body: JSON.stringify( { id } ),
  } ).catch( () => {} )
}
