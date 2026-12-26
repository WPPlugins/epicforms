import React, { useEffect, useRef, useState } from 'react'
import { useController, useFormContext } from 'react-hook-form'
import { FilesGrid, FilesList, UppyContextProvider } from '@uppy/react'

import Label from '@epicformbuilder/public/form/components/Label'
import Hint from '@epicformbuilder/public/form/components/Hint'
import Error from '@epicformbuilder/public/form/components/Error'

import '@uppy/react/css/style.css'

import { removeFile, UPLOAD_FAILED, UploadRequestError } from './api'
import { createUppy, type FileFieldJson } from './uppy'
import Dropzone from './Dropzone'

// The visitor-side File field:
//  - its value is the list of items the server recorded `{ id, name, size, type }`;
//    on submit the server keeps only items it recorded for this session;
//  - every request carries the form load's submission token, read at call
//    time (a fresh one is issued after each successful submit);
//  - removing an uploaded file tells the server, which deletes it; emptying
//    the field after a successful submit does not (the files belong to the entry).

export interface UploadedItem {
  id: string
  name: string
  size: number
  type?: string
}

export interface UploadFieldProps extends FileFieldJson {
  label?: string
  showLabel?: boolean
  placeholder?: string
  hint?: string
  showHint?: boolean
  required?: boolean
  errorTextRequired?: string
  uploadedFilesViewType?: 'list' | 'grid'
}

export const STILL_UPLOADING = 'Please wait, the files are still uploading…'
export const REQUIRED_DEFAULT = 'Please upload a file.'

/** The field's "too few files" text. */
export function minimumText( min: number ): string {
  return `Please upload at least ${ min } ${ 1 === min ? 'file' : 'files' }.`
}

/** The recorded item in an upload's response body, or null. */
export function itemOf( body: unknown ): UploadedItem | null {
  const item = body as Partial<UploadedItem> | null
  return item && 'string' === typeof item.id && '' !== item.id
    ? { id: item.id, name: String( item.name ?? '' ), size: Number( item.size ?? 0 ), type: String( item.type ?? '' ) }
    : null
}

export default function UploadField( props: UploadFieldProps ) {
  const {
    id, label, showLabel, placeholder, hint, showHint, required, errorTextRequired,
    minNumberOfFiles, uploadedFilesViewType,
  } = props

  const {
    form, submission, control, setError, clearErrors, setValue,
    formState: { isSubmitSuccessful, submitCount },
  } = useFormContext() as any

  const formUid: string = form?.id ?? ''

  const tokenRef = useRef<string>( submission ?? '' )
  tokenRef.current = submission ?? ''

  const [ uppy ] = useState( () => createUppy( formUid, props, () => tokenRef.current ) )

  const uploading = () => uppy.getFiles().some( ( f: any ) => f.progress?.uploadStarted && ! f.progress?.uploadComplete && ! f.error )

  const {
    field: { value, onChange },
    fieldState: { invalid, error },
  } = useController( {
    name: id,
    control,
    defaultValue: [],
    rules: {
      validate: ( val: unknown ) => {
        if ( uploading() ) return STILL_UPLOADING

        const count = Array.isArray( val ) ? val.length : 0

        if ( required && 0 === count ) return errorTextRequired || REQUIRED_DEFAULT

        const min = 'number' === typeof minNumberOfFiles ? minNumberOfFiles : 0
        if ( 0 < count && count < min ) return minimumText( min )

        return true
      },
    },
  } )

  const valueRef = useRef<UploadedItem[]>( Array.isArray( value ) ? value : [] )
  valueRef.current = Array.isArray( value ) ? value : []
  const onChangeRef = useRef( onChange )
  onChangeRef.current = onChange

  // Recorded item ids by Uppy file id, for removal.
  const ids = useRef<Record<string, string>>( {} )
  // Set while the field itself empties Uppy (after submit, on unmount).
  const silent = useRef( false )

  useEffect( () => {
    const onSuccess = ( file: any, response: any ) => {
      const item = itemOf( response?.body )
      if ( ! file || ! item ) return

      ids.current[ file.id ] = item.id

      if ( valueRef.current.some( v => v.id === item.id ) ) return

      const next = [ ...valueRef.current, item ]
      valueRef.current = next
      onChangeRef.current( next )
    }

    const onRemoved = ( file: any ) => {
      const itemId = file ? ids.current[ file.id ] : undefined
      if ( ! itemId ) return
      delete ids.current[ file.id ]

      const next = valueRef.current.filter( v => v.id !== itemId )
      if ( next.length !== valueRef.current.length ) {
        valueRef.current = next
        onChangeRef.current( next )
      }

      if ( ! silent.current ) {
        removeFile( formUid, id, tokenRef.current, itemId )
      }
    }

    const onRestriction = ( _file: unknown, err: unknown ) => {
      setError( id, { type: 'restriction', message: err instanceof window.Error ? err.message : String( err ) } )
    }

    // Only the server's own fixed messages reach the visitor.
    const onUploadError = ( _file: unknown, err: unknown ) => {
      setError( id, { type: 'upload', message: err instanceof UploadRequestError && err.message ? err.message : UPLOAD_FAILED } )
    }

    const onAdded = () => clearErrors( id )

    uppy.on( 'upload-success', onSuccess as any )
    uppy.on( 'file-removed', onRemoved as any )
    uppy.on( 'restriction-failed', onRestriction as any )
    uppy.on( 'upload-error', onUploadError as any )
    uppy.on( 'file-added', onAdded as any )

    return () => {
      uppy.off( 'upload-success', onSuccess as any )
      uppy.off( 'file-removed', onRemoved as any )
      uppy.off( 'restriction-failed', onRestriction as any )
      uppy.off( 'upload-error', onUploadError as any )
      uppy.off( 'file-added', onAdded as any )
    }
  }, [ uppy, formUid, id, setError, clearErrors ] )

  // After a successful submit: empty the picker and the value, silently.
  const clearedFor = useRef<number | null>( null )
  useEffect( () => {
    if ( ! isSubmitSuccessful || clearedFor.current === submitCount ) return
    clearedFor.current = submitCount

    silent.current = true
    try {
      uppy.cancelAll()
    } finally {
      silent.current = false
    }
    ids.current = {}

    clearErrors( id )
    /* The form's reset after a send zeroes submitCount and runs this again
       with the value already empty: setting it would still announce a change
       of the answers to whoever follows them. */
    if ( 0 === valueRef.current.length ) return
    valueRef.current = []
    setValue( id, [], { shouldValidate: false, shouldDirty: false } )
  }, [ isSubmitSuccessful, submitCount, uppy, id, setValue, clearErrors ] )

  // Unmount: stop uploads; recorded files are left for the purge.
  useEffect( () => () => {
    silent.current = true
    try {
      uppy.cancelAll()
      ;( uppy as any ).destroy?.()
    } catch {
      // Uppy may already be closed.
    }
  }, [ uppy ] )

  return (
    <>
      { showLabel && <Label id={ id } label={ label } required={ required }/> }

      <div className="epicforms-upload">
        <UppyContextProvider uppy={ uppy }>
          <Dropzone text={ placeholder }/>
          { 'grid' === uploadedFilesViewType ? <FilesGrid/> : <FilesList/> }
        </UppyContextProvider>
      </div>

      { showHint && hint && <Hint hint={ hint }/> }

      { invalid && <Error error={ error?.message }/> }
    </>
  )
}
