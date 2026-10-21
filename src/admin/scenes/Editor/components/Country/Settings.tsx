import React from 'react'
import { useDispatch } from 'react-redux'
import { Country as Countries } from 'country-state-city'

import OptionsSVG from '@epicformbuilder/admin/images/options.svg?react'
import { updateComponentProperty } from '@epicformbuilder/admin/data'

import CountryOptions from '../CountryOptions'
import { SettingsTab, Placeholder, DataTag, HelpCenter, Hint, Label, Required } from '@epicformbuilder/admin/editor/components'
import { CountryProps } from './types'

export default function Country({
  id, label, showLabel, placeholder,
  options, defaults, hint, showHint, tag, required, errorEmptyData
}: CountryProps) {

  const countries = 0 < options.length ? options : Countries.getAllCountries()

  const tabs = {
    general: true,
    validation: false,
    advanced: false,
    help: false
  }

  const dispatch = useDispatch()

  const onChange = (id: string, property: string) => (event: React.ChangeEvent<HTMLInputElement>) => {
    const booleanProperties = ['showLabel', 'showPlaceholder', 'showHint', 'required'];
    const value = 0 <= booleanProperties.indexOf( property )
      ?event.target.checked
      :event.target.value
    dispatch( updateComponentProperty( id, property, value ) )
  }

  function handleResetOptions(e: React.MouseEvent<HTMLAnchorElement>) {
    e.preventDefault()
    dispatch(updateComponentProperty(id, 'options', Countries.getAllCountries()))
  }

  function handleResetDefaults(e: React.MouseEvent<HTMLAnchorElement>) {
    e.preventDefault()
    dispatch(updateComponentProperty(id, 'defaults', []))
  }

  return (
    <div className="tabs">

      <SettingsTab
        id="country-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label htmlId="country" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange } />
        <Placeholder
          htmlId="country"
          id={ id }
          placeholder={ placeholder }
          showPlaceholder={ undefined }
          onChange={ onChange }
        />
        {/* OPTIONS SETTINGS */}
        <div className="component-settings__section">
          <div className="component-settings__row-flex component-settings__row-flex_option">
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
          <CountryOptions
            id={ id }
            options={ countries }
            defaults={ defaults }
          />
          <div className="component-settings__row-flex component-settings__row-flex_option-last">
            <div className="component-settings__description component-settings__description_option">
              A set of options for your Country component
            </div>
          </div>
        </div>
        <Hint htmlId="country" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="country-settings-validation"
        label="validation and error messages"
        checked={ tabs.validation }
      >
        <Required htmlId="country" id={ id } required={ required } errorEmptyData={ errorEmptyData } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="country-settings-advanced"
        label="advanced"
        checked={ tabs.advanced }
      >
        <DataTag id={ id } tag={ tag } onChange={ onChange(id, 'tag') } />
      </SettingsTab>

      {/*<SettingsTab*/}
      {/*  id="country-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="country" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}