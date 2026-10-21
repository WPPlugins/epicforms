import React from 'react'
import { useDispatch } from 'react-redux'

import { updateComponentProperty } from '@epicformbuilder/admin/data'
import { SettingsTab, DataTag, Label, Placeholder, Hint, Required, HelpCenter } from '@epicformbuilder/admin/editor/components'

export default function Email ({
  id, label, showLabel, placeholder, hint, showHint,
  tag, required, errorEmptyData, errorWrongData
}) {

  const tabs = {
    general: true,
    validation: false,
    advanced: false,
    help: true
  }

  const dispatch = useDispatch()

  const onChange = (id, property) => event => {
    const booleanProperties = ['showLabel', 'showHint', 'required'];
    const value = 0 <= booleanProperties.indexOf(property)
      ?event.target.checked
      :event.target.value
    dispatch(updateComponentProperty(id, property, value))
  }

  return (
    <div className="tabs">

      <SettingsTab
        id="email-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label htmlId="email" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange } />
        <Placeholder id={ id } placeholder={ placeholder } onChange={ onChange } />
        <Hint htmlId="email" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="email-settings-validation"
        label="validation and error messages"
        checked={ tabs.validation }
      >
        <Required htmlId="email" id={ id } required={ required } errorEmptyData={ errorEmptyData } onChange={ onChange } />
        <div className="component-settings__section">
          <div className="component-settings__row">
            <div className="component-settings__title-small">
              Error message for: “Email you provided is of a wrong format.”
            </div>
            <input
              type="text"
              className="input-default input-default_dark"
              value={ errorWrongData }
              onChange={ onChange(id, 'errorWrongData') }
            />
            <div className="component-settings__description">
              Enter error message text in case input is not a proper email
            </div>
          </div>
        </div>
      </SettingsTab>

      <SettingsTab
        id="email-settings-advanced"
        label="advanced"
        checked={ tabs.advanced }
      >
        <DataTag id={ id } tag={ tag } onChange={ onChange(id, 'tag') } />
      </SettingsTab>

      {/*<SettingsTab*/}
      {/*  id="email-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="email" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}