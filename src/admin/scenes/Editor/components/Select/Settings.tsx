import React from 'react'
import { useDispatch } from 'react-redux'

import OptionsSVG from '@epicformbuilder/admin/images/options.svg?react'

import { updateComponentProperty } from '@epicformbuilder/admin/data'
import Options from '../Options'
import { SettingsTab, DataTag, Label, Placeholder, Hint, Required, HelpCenter } from '@epicformbuilder/admin/editor/components'

type SelectProps = {
  id: string
  label: string
  showLabel: boolean
  placeholder: string
  options: string[]
  defaults: string[]
  hint: string
  showHint: boolean
  tag: string
  required: boolean
  errorEmptyData: string
  errorWrongData: string
}
export default function Select({
  id,
  label,
  showLabel,
  placeholder,
  options,
  defaults,
  hint,
  showHint,
  tag,
  required,
  errorEmptyData,
  errorWrongData
}: SelectProps) {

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
      ? event.target.checked
      : event.target.value
    dispatch( updateComponentProperty( id, property, value ) )
  }

  function handleResetDefaults( e: React.MouseEvent<HTMLAnchorElement> ) {
    e.preventDefault()
    dispatch( updateComponentProperty( id, 'defaults', [] ) )
  }

  return (
    <div className="tabs">

      <SettingsTab
        id="select-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label htmlId="select" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange } />
        <Placeholder htmlId="select" id={ id } placeholder={ placeholder } showPlaceholder={ undefined } onChange={ onChange } />
        {/* OPTIONS SETTINGS */}
        <div className="component-settings__section">
          <div className="component-settings__row-flex component-settings__row-flex_option">
            <div className="component-settings__title">
              <OptionsSVG/>
              Options
            </div>
            <div className="switch__container">
              <a href="#" className="components-panel__link btn__templates-builder" onClick={ handleResetDefaults }>Reset selection</a>
            </div>
          </div>
          <Options id={ id } options={ options } defaults={ defaults } type="radio" />
          <div className="component-settings__row-flex component-settings__row-flex_option-last">
            <div className="component-settings__description component-settings__description_option">
              A set of options for your Select component
            </div>
          </div>
        </div>
        <Hint htmlId="select" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="select-settings-validation"
        label="validation and error messages"
        checked={ tabs.validation }
      >
        <Required htmlId="select" id={ id } required={ required } errorEmptyData={ errorEmptyData } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="select-settings-advanced"
        label="advanced"
        checked={ tabs.advanced }
      >
        <DataTag id={ id } tag={ tag } onChange={ onChange(id, 'tag') } />
      </SettingsTab>

      {/*<SettingsTab*/}
      {/*  id="select-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="select" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}