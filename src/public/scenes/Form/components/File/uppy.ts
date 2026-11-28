// The File field's Uppy instance: restrictions and error texts from the
// field settings, and @uppy/xhr-upload to core's upload route. The server
// re-checks everything; these restrictions only spare the visitor a refused
// upload.
import Uppy from '@uppy/core'
import XHRUpload from '@uppy/xhr-upload'

import { addOnHeaders } from '@epicformbuilder/common/services/requestHeaders'
import { messageOf, TOKEN_HEADER, UPLOAD_FAILED, UploadRequestError, uploadUrl } from './api'

export interface FileFieldJson {
  id: string
  multiple?: boolean
  maxFileSize?: number
  maxTotalFileSize?: number
  maxNumberOfFiles?: number
  minNumberOfFiles?: number
  allowedFileTypes?: string[]
  errorTextYouCanOnlyUploadX?: string
  errorTextAggregateExceedsSize?: string
  errorTextExceedsSize?: string
  errorTextYouCanOnlyUploadFileTypes?: string
  errorTextNoMoreFilesAllowed?: string
  errorTextNoDuplicates?: string
  [ key: string ]: unknown
}

const positive = ( n: unknown ): number | null => ( 'number' === typeof n && n > 0 ? n : null )

/**
 * Uppy restrictions from the field. A single-file field allows one file
 * whatever its count says; a non-positive count reads as 1 (as on the server).
 */
export function buildRestrictions( field: FileFieldJson ) {
  const types = Array.isArray( field.allowedFileTypes ) ? field.allowedFileTypes.filter( t => 'string' === typeof t && '' !== t ) : []

  return {
    maxFileSize: positive( field.maxFileSize ),
    maxTotalFileSize: positive( field.maxTotalFileSize ),
    maxNumberOfFiles: false === field.multiple ? 1 : Math.max( 1, positive( field.maxNumberOfFiles ) ?? 1 ),
    minNumberOfFiles: positive( field.minNumberOfFiles ),
    allowedFileTypes: 0 < types.length ? types : null,
  }
}

/** Uppy locale from the field's error texts; a blank text keeps Uppy's own. */
export function buildLocale( field: FileFieldJson ) {
  const strings: Record<string, unknown> = {}
  const set = ( key: string, text: unknown, plural = false ) => {
    if ( 'string' !== typeof text || '' === text ) return
    strings[ key ] = plural ? { 0: text, 1: text } : text
  }

  set( 'youCanOnlyUploadX', field.errorTextYouCanOnlyUploadX, true )
  set( 'aggregateExceedsSize', field.errorTextAggregateExceedsSize )
  set( 'exceedsSize', field.errorTextExceedsSize )
  set( 'youCanOnlyUploadFileTypes', field.errorTextYouCanOnlyUploadFileTypes )
  set( 'noMoreFilesAllowed', field.errorTextNoMoreFilesAllowed )
  set( 'noDuplicates', field.errorTextNoDuplicates )

  return { pluralize: ( n: number ) => ( 1 === n ? 0 : 1 ), strings }
}

/** @uppy/xhr-upload options for core's upload route. */
export function xhrOptions( form: string, field: string, token: () => string ) {
  return {
    id: `xhr-${ form }-${ field }`,
    endpoint: uploadUrl( form, field ),
    method: 'post' as const,
    formData: true,
    fieldName: 'file',
    allowedMetaFields: [] as string[],
    headers: () => ( { ...addOnHeaders(), [ TOKEN_HEADER ]: token() } ),
    // A refusal (4xx) is final; only a lost connection, the rate limit or a
    // server error is worth retrying.
    shouldRetry: ( xhr: { status: number } ) => 0 === xhr.status || 429 === xhr.status || xhr.status >= 500,
    // The server's own fixed message for a refused upload.
    onAfterResponse: ( xhr: { status: number, responseText: string } ) => {
      if ( xhr.status >= 400 ) {
        throw new UploadRequestError( messageOf( xhr.responseText ) ?? UPLOAD_FAILED, xhr.status )
      }
    },
  }
}

export function createUppy( form: string, field: FileFieldJson, token: () => string ): Uppy {
  const uppy = new Uppy( {
    id: `uppy-${ form }-${ field.id }`,
    autoProceed: true,
    allowMultipleUploadBatches: true,
    restrictions: buildRestrictions( field ),
    locale: buildLocale( field ) as any,
  } )

  uppy.use( XHRUpload as any, xhrOptions( form, field.id, token ) )

  return uppy
}
