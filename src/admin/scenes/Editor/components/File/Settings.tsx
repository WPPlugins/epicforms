import React from 'react'
import { useDispatch, useSelector } from 'react-redux'
import ReactSelect from 'react-select'

import { getFormSelector, updateComponentProperty } from '@epicformbuilder/admin/data'
import SettingsTab from '@epicformbuilder/admin/editor/components/SettingsTab'
import Label from '@epicformbuilder/admin/editor/components/Label'
import Placeholder from '@epicformbuilder/admin/editor/components/Placeholder'
import Hint from '@epicformbuilder/admin/editor/components/Hint'
import Required from '@epicformbuilder/admin/editor/components/Required'
import DataTag from '@epicformbuilder/admin/editor/components/DataTag'
import AddonSlotErrorBoundary from '../../../../components/AddonSlots/ErrorBoundary'

import { FILE_TYPES, SIZES, TOTAL_SIZES, formatBytes } from './fileTypes'
import { fieldStorage, serverMaxUpload, storageChoices, storagePart } from './storage'

export interface FileSettingsProps {
  id: string
  label?: string
  showLabel?: boolean
  placeholder?: string
  hint?: string
  showHint?: boolean
  multiple?: boolean
  maxFileSize?: number
  maxTotalFileSize?: number
  maxNumberOfFiles?: number
  minNumberOfFiles?: number
  allowedFileTypes?: string[]
  storage?: string
  storageSettings?: Record<string, unknown>
  tag?: string
  required?: boolean
  uploadedFilesViewType?: 'grid' | 'list'
  errorTextRequired?: string
  errorTextYouCanOnlyUploadX?: string
  errorTextAggregateExceedsSize?: string
  errorTextExceedsSize?: string
  errorTextYouCanOnlyUploadFileTypes?: string
  errorTextNoMoreFilesAllowed?: string
  errorTextNoDuplicates?: string
  [ key: string ]: unknown
}

type Option = { value: string, label: string }

const BOOLEANS = [ 'showLabel', 'showHint', 'multiple', 'required' ]
const INTEGERS = [ 'maxFileSize', 'maxTotalFileSize', 'maxNumberOfFiles', 'minNumberOfFiles' ]

// The shared Required control writes `errorEmptyData`; this field keeps its
// own `errorTextRequired` (the text Uppy-era forms already use).
const RENAMED: Record<string, string> = { errorEmptyData: 'errorTextRequired' }

/** Settings of a File Upload field. */
export default function File( props: FileSettingsProps ) {
  const {
    id, label, showLabel, placeholder, hint, showHint, multiple,
    maxFileSize, maxTotalFileSize, maxNumberOfFiles, minNumberOfFiles, allowedFileTypes,
    tag, required, uploadedFilesViewType,
    errorTextRequired, errorTextYouCanOnlyUploadX, errorTextAggregateExceedsSize, errorTextExceedsSize,
    errorTextYouCanOnlyUploadFileTypes, errorTextNoMoreFilesAllowed, errorTextNoDuplicates,
  } = props

  const dispatch = useDispatch()
  const form = useSelector( getFormSelector )

  const update = ( property: string, value: unknown ) => dispatch( updateComponentProperty( id, property, value ) )

  // Same (id, property) => handler shape core's shared controls call.
  const onChange = ( _id: string, property: string ) => ( event: any ) => {
    const { checked, value } = event.target
    const key = RENAMED[ property ] ?? property

    if ( 'uploadedFilesViewType' === key ) {
      update( key, checked ? 'grid' : 'list' )
    } else if ( BOOLEANS.includes( key ) ) {
      update( key, Boolean( checked ) )
    } else if ( INTEGERS.includes( key ) ) {
      update( key, parseInt( value, 10 ) || 0 )
    } else {
      update( key, value )
    }
  }

  const types = Array.isArray( allowedFileTypes ) ? allowedFileTypes : []

  const toggleType = ( type: string ) => ( event: React.ChangeEvent<HTMLInputElement> ) => {
    update( 'allowedFileTypes', event.target.checked
      ? [ ...types.filter( t => t !== type ), type ]
      : types.filter( t => t !== type ) )
  }

  // An error message input with its "Shown when..." text below it, the
  // same layout the shared Required control uses.
  const textRow = ( property: string, value: string | undefined, description: string ) => (
    <div className="component-settings__row">
      <input
        id={ `${ id }-${ property }` }
        type="text"
        className="input-default input-default_dark"
        value={ value ?? '' }
        onChange={ onChange( id, property ) }
      />
      <label className="component-settings__description" htmlFor={ `${ id }-${ property }` }>{ description }</label>
    </div>
  )

  const toggleRow = ( property: string, checked: boolean, title: string ) => (
    <div className="component-settings__section">
      <div className="component-settings__row-flex">
        <div className="component-settings__title">{ title }</div>
        <div className="switch__container">
          <label className="switch" htmlFor={ `${ id }-${ property }` }>
            <input
              id={ `${ id }-${ property }` }
              type="checkbox"
              checked={ checked }
              onChange={ onChange( id, property ) }
            />
            <div className="slider round"/>
          </label>
        </div>
      </div>
    </div>
  )

  const sizeOptions = ( list: typeof SIZES ): Option[] => list.map( o => ( { value: String( o.value ), label: o.label } ) )

  const sizeSelect = ( property: string, value: number | undefined, list: typeof SIZES ) => {
    const options = sizeOptions( list )
    const current = options.find( o => o.value === String( value ?? '' ) )
      ?? ( value ? { value: String( value ), label: formatBytes( value ) } : null )

    return (
      <div className="component-settings__custom_select">
        <ReactSelect<Option>
          inputId={ `${ id }-${ property }` }
          className="react-select"
          classNamePrefix="select"
          isSearchable={ false }
          placeholder="No limit"
          options={ options }
          value={ current }
          onChange={ option => option && update( property, parseInt( option.value, 10 ) || 0 ) }
        />
      </div>
    )
  }

  // Storage: every backend the server has registered, `local` first. A field
  // still set to a backend that's gone shows it as unavailable.
  const choices = storageChoices()
  const storage = fieldStorage( props )
  const storageOptions: Option[] = choices.map( c => ( { value: c.id, label: c.label } ) )
  const currentStorage = storageOptions.find( o => o.value === storage ) ?? { value: storage, label: `${ storage } (not available)` }
  const StorageSettings = storagePart( storage )?.Settings
  const showStorage = choices.length > 1 || ! choices.some( c => c.id === storage )

  const chooseStorage = ( next: string ) => {
    if ( next === storage ) return
    update( 'storage', next )
    update( 'storageSettings', {} )
  }

  const serverMax = serverMaxUpload()
  const overServer = serverMax > 0 && Number( maxFileSize ) > serverMax

  return (
    <div className="tabs">
      <SettingsTab id={ `${ id }-file-general` } label="general" checked={ true }>
        <Label htmlId="file" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange }/>
        <Placeholder htmlId="file" id={ id } placeholder={ placeholder } onChange={ onChange }/>
        <Hint htmlId="file" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange }/>
        { toggleRow( 'multiple', false !== multiple, 'Allow more than one file' ) }
        { toggleRow( 'uploadedFilesViewType', 'grid' === uploadedFilesViewType, 'Show chosen files as a grid' ) }
      </SettingsTab>

      { showStorage && (
        <SettingsTab id={ `${ id }-file-storage` } label="storage" checked={ false }>
          <div className="component-settings__section">
            <div className="component-settings__row">
              <label className="component-settings__title" htmlFor={ `${ id }-storage` }>Where files are stored</label>
              <div className="component-settings__custom_select">
                <ReactSelect<Option>
                  inputId={ `${ id }-storage` }
                  className="react-select"
                  classNamePrefix="select"
                  isSearchable={ false }
                  options={ storageOptions }
                  value={ currentStorage }
                  onChange={ option => option && chooseStorage( option.value ) }
                />
              </div>
              <div className="component-settings__description">
                Files stored on this website are kept in a private folder and only administrators can download them.
              </div>
            </div>
          </div>

          { StorageSettings && (
            <AddonSlotErrorBoundary>
              <StorageSettings
                field={ props }
                form={ form }
                update={ settings => update( 'storageSettings', settings ) }
              />
            </AddonSlotErrorBoundary>
          ) }
        </SettingsTab>
      ) }

      <SettingsTab id={ `${ id }-file-validation` } label="validation and error messages" checked={ false }>
        <Required
          htmlId="file"
          id={ id }
          required={ required }
          errorEmptyData={ errorTextRequired }
          onChange={ onChange }
          requiredHintText="Shown when the field is required and no file was uploaded."
        />

        <div className="component-settings__section">
          <div className="component-settings__row">
            <label className="component-settings__title" htmlFor={ `${ id }-maxFileSize` }>Largest file</label>
            { sizeSelect( 'maxFileSize', maxFileSize, SIZES ) }
            { overServer && (
              <div className="component-settings__description" role="alert">
                This server accepts files up to { formatBytes( serverMax ) }; larger files will be refused.
              </div>
            ) }
          </div>
          { textRow( 'errorTextExceedsSize', errorTextExceedsSize, 'Shown when a file is too large (%{file} is its name, %{size} the limit).' ) }
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row">
            <label className="component-settings__title" htmlFor={ `${ id }-maxTotalFileSize` }>All files together</label>
            { sizeSelect( 'maxTotalFileSize', maxTotalFileSize, TOTAL_SIZES ) }
          </div>
          { textRow( 'errorTextAggregateExceedsSize', errorTextAggregateExceedsSize, 'Shown when the files together are too large.' ) }
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row">
            <div className="component-settings__title">Number of files</div>
            <div style={ { display: 'flex', flexDirection: 'row', gap: '20px', marginTop: '20px' } }>
              <label style={ { flex: 'auto' } }>
                <div className="component-settings__title-small">At least</div>
                <input
                  type="number"
                  min={ 0 }
                  name="minNumberOfFiles"
                  className="input-default input-default_dark"
                  value={ String( minNumberOfFiles ?? '' ) }
                  onChange={ onChange( id, 'minNumberOfFiles' ) }
                />
              </label>
              <label style={ { flex: 'auto' } }>
                <div className="component-settings__title-small">At most</div>
                <input
                  type="number"
                  min={ 1 }
                  name="maxNumberOfFiles"
                  disabled={ false === multiple }
                  className="input-default input-default_dark"
                  value={ false === multiple ? '1' : String( maxNumberOfFiles ?? '' ) }
                  onChange={ onChange( id, 'maxNumberOfFiles' ) }
                />
              </label>
            </div>
          </div>
          { textRow( 'errorTextNoMoreFilesAllowed', errorTextNoMoreFilesAllowed, 'Shown when no more files can be added.' ) }
          { textRow( 'errorTextYouCanOnlyUploadX', errorTextYouCanOnlyUploadX, 'Shown when too many files are chosen (%{smart_count} is the limit).' ) }
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row">
            <div className="component-settings__title">File types</div>
            <div className="component-settings__description">
              Leave all unticked to accept every type Epic Forms allows. Web pages, scripts, SVG images and programs are never accepted.
            </div>
            <div className="component-settings__checklist">
              { FILE_TYPES.map( type => (
                <div key={ type.value }>
                  <input
                    id={ `${ id }-type-${ type.value }` }
                    className="custom-checkbox"
                    type="checkbox"
                    value={ type.value }
                    checked={ types.includes( type.value ) }
                    onChange={ toggleType( type.value ) }
                  />
                  <label htmlFor={ `${ id }-type-${ type.value }` }>{ type.label }</label>
                </div>
              ) ) }
            </div>
          </div>
          { textRow( 'errorTextYouCanOnlyUploadFileTypes', errorTextYouCanOnlyUploadFileTypes, 'Shown when a file’s type isn’t accepted (%{types} lists the types).' ) }
        </div>

        <div className="component-settings__section">
          { textRow( 'errorTextNoDuplicates', errorTextNoDuplicates, 'Shown when the same file is added twice (%{fileName} is its name).' ) }
        </div>
      </SettingsTab>

      <SettingsTab id={ `${ id }-file-advanced` } label="advanced" checked={ false }>
        <DataTag id={ id } tag={ tag } onChange={ onChange( id, 'tag' ) }/>
      </SettingsTab>
    </div>
  )
}
