import React, { useState, useMemo } from 'react'
import { useDispatch, useSelector } from 'react-redux'
import ReactSelect from 'react-select'
import { Country } from 'country-state-city'

import OptionsSVG from '@epicformbuilder/admin/images/options.svg?react'
import PlaceholderSVG from '@epicformbuilder/admin/images/settings/placeholder.svg?react'

import { updateComponentProperties, updateComponentProperty } from '@epicformbuilder/admin/data'

import StateOptions from '../StateOptions'
import { SettingsTab, DataTag, Label, Hint, Required, HelpCenter } from '@epicformbuilder/admin/editor/components'

const getCountryFormComponents = store =>
  store.Editor.data.form.steps
    .reduce(
      ( acc, step ) =>
        acc.concat( step.fields.reduce(
          ( res, field ) => {
            if ( 'Country' === field.component ) {
              res.push( field )
            }
            return res
          },
          []
        )),
      []
    )

const getCountryComponentOptionsByTag = ( tag, countryComponents ) => {
  const options = countryComponents.find( field => field.tag === tag )?.options || []
  return options.length && options || null
}

export default function State({
  id, label, showLabel, placeholder, showPlaceholder,
  showSelect, fixed, source, options, defaults,
  hint, showHint, tag, required, errorEmptyData
}) {

  const [country, setCountry] = useState( '' )

  /*
   * if `fixed` is 'TRUE' then `source` is a country code e.g. 'US'
   * so we check if there is a record in `defaults` for the `source`
   *
   * if `fixed` is 'FALSE' then `source` is a country component's tag
   * so we use useSelector to get linked field value by tag and see
   * its value inside `submission` redux store, then we check if there
   * is a record in `defaults` for the linked field's value
   */

  const countryFormComponents = useSelector( getCountryFormComponents )

  const countryComponentsForSelect = useMemo( () =>
      countryFormComponents.map( field => ( { value: field.id, label: field.label } ) ),
      [ countryFormComponents ] )

  const tabs = {
    general: true,
    validation: false,
    advanced: false,
    help: false
  }

  const dispatch = useDispatch()

  function getCountryCode() {
    return fixed ? ( country ? country.isoCode : '' ) : ( source || '' )
  }

  const onChange = ( id, property ) => event => {
    const booleanProperties = [ 'showLabel', 'showHint', 'showSelect', 'fixed', 'required' ]
    const value = 0 <= booleanProperties.indexOf( property )
      ? event.target.checked
      : event.target.value
    dispatch( updateComponentProperty( id, property, value ) )
  }

  function handleFixedChange( event ) {
    dispatch( updateComponentProperties( id, {
      fixed: ! event.target.checked,
      source: ''
    } ) )
  }

  function handleResetOptions(e) {
    e.preventDefault()
    dispatch( updateComponentProperty( id, 'options', {} ) )
  }

  function handleResetDefaults(e) {
    e.preventDefault()
    dispatch( updateComponentProperty( id, 'defaults', {} ) )
  }

  function handleCountrySelect( option ) {
    if ( fixed ) {
      setCountry( option )
    } else {
      onChange( id, 'source' )({ target: { value: option.value }} )
    }
  }

  return (
    <div className="tabs">

      <SettingsTab
        id="state-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label htmlId="state" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange } />
        {/* PLACEHOLDER SETTINGS */}
        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <div className="component-settings__title">
              <PlaceholderSVG/>
              Placeholder
            </div>
            {
              ! showSelect && (
                <div className="switch__container">
                  <label className="switch" htmlFor="state-settings-enable-placeholder">
                    <input
                      id="state-settings-enable-placeholder"
                      type="checkbox"
                      checked={ showPlaceholder }
                      onChange={ onChange( id, 'showPlaceholder' ) }
                    />
                    <div className="slider round"/>
                  </label>
                </div>
              )
            }
          </div>
          <div className="component-settings__row">
            <input
              type="text"
              className="input-default input-default_dark"
              value={ placeholder }
              onChange={ onChange( id, 'placeholder' ) }
            />
            <div className="component-settings__description">
              Usually, a placeholder is a sample of what kind of input you expect.
            </div>
          </div>
        </div>
        {/* SHOW AS SELECT SETTINGS */}
        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <div className="component-settings__title">
              <OptionsSVG/>
              Show as Select
            </div>
            <div className="switch__container">
              <label className="switch" htmlFor="state-settings-show-select">
                <input
                  id="state-settings-show-select"
                  type="checkbox"
                  checked={ showSelect }
                  onChange={ onChange( id, 'showSelect' ) }
                />
                <div className="slider round"/>
              </label>
            </div>
          </div>
        </div>
        {
          /* COUNTRY FIELD REFERENCE SETTINGS */
          showSelect && (
            <div className="component-settings__section">
              <div className="component-settings__row-flex">
                <div className="component-settings__title">
                  <OptionsSVG/>
                  Country field
                </div>
                {/*<div className="switch__container">
                  <label className="switch" htmlFor="state-settings-fixed">
                    <input
                      id="state-settings-fixed"
                      type="checkbox"
                      checked={ ! fixed }
                      onChange={ handleFixedChange }
                    />
                    <div className="slider round" />
                  </label>
                </div>*/}
              </div>
              <div className="component-settings__row">
                <div className="component-settings__custom_select">
                  <ReactSelect
                    className="react-select"
                    classNamePrefix="select"
                    placeholder={ 'Pick a field reference' }
                    options={ countryComponentsForSelect }
                    value={ ! fixed && source && ( { value: source, label: countryComponentsForSelect.find( c => c.value === source)?.label } ) }
                    onChange={ source => onChange( id, 'source' )( { target: { value: source.value } } ) }
                  />
                </div>
                <div className="component-settings__description">
                  Select one of the Country fields in your form to grab a list of countries from it.
                  State select field will also automatically switch its regions according to Country selected.
                </div>
              </div>
            </div>
          )
        }
        {
          /* COUNTRY SETTINGS */
          showSelect && false && (
            <div className="component-settings__section">
              <div className="component-settings__row-flex">
                <div className="component-settings__title">
                  <OptionsSVG/>
                  Country
                </div>
              </div>
              <div className="component-settings__row">
                <div className="component-settings__custom_select">
                  <ReactSelect
                    className="react-select"
                    classNamePrefix="select"
                    placeholder={ 'Select a country to customize its regions list.' }
                    options={ false === fixed ? getCountryComponentOptionsByTag( source, countryFormComponents ) : Country.getAllCountries() }
                    getOptionLabel={ ( option ) => `${ option.flag } ${ option.name }` }
                    getOptionValue={ ( option ) => option.isoCode }
                    onChange={ handleCountrySelect }
                  />
                </div>
                <div className="component-settings__description">
                  Select a country to load its regions into Options below and customize it.
                </div>
              </div>
            </div>
          )
        }
        {
          /* OPTIONS SETTINGS */
          showSelect && false && (
            <div className="component-settings__section">
              <div className="component-settings__row-flex">
                <div className="component-settings__title">
                  <OptionsSVG/>
                  Options
                </div>
                <div className="switch__container">
                  <a href="#" className="components-panel__link btn__templates-builder" onClick={ handleResetOptions }>Reset to defaults</a>
                  &nbsp;&nbsp;|&nbsp;&nbsp;
                  <a href="#" className="components-panel__link btn__templates-builder" onClick={ handleResetDefaults }>Reset selection</a>
                </div>
              </div>
              <div className="component-settings__row">
                <StateOptions
                  id={ id }
                  country={ getCountryCode() }
                  options={ options }
                  defaults={ defaults }
                  radio={ true }
                />
              </div>
            </div>
          )
        }
        <Hint htmlId="state" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="state-settings-validation"
        label="validation and error messages"
        checked={ tabs.validation }
      >
        <Required htmlId="state" id={ id } required={ required } errorEmptyData={ errorEmptyData } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="state-settings-advanced"
        label="advanced"
        checked={ tabs.advanced }
      >
        <DataTag id={ id } tag={ tag } onChange={ onChange( id, 'tag' ) } />
      </SettingsTab>

      {/*<SettingsTab*/}
      {/*  id="state-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="state" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}
