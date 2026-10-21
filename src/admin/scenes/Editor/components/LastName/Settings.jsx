import React from 'react'
import { useDispatch } from 'react-redux'

import { updateComponentProperty } from '@epicformbuilder/admin/data'
import { SettingsTab, DataTag, Label, Placeholder, Hint, Required, HelpCenter } from '@epicformbuilder/admin/editor/components'

export default function LastName ({
  id, label, showLabel, placeholder, hint, showHint,
  tag, required, errorEmptyData
}) {

  const tabs = {
    general: true,
    validation: true,
    advanced: true,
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
        id="lastname-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label htmlId="lastname" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange } />
        <Placeholder id={ id } placeholder={ placeholder } onChange={ onChange } />
        <Hint htmlId="lastname" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="lastname-settings-validation"
        label="validation and error messages"
        checked={ tabs.validation }
      >
        <Required htmlId="lastname" id={ id } required={ required } errorEmptyData={ errorEmptyData } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="lastname-settings-advanced"
        label="advanced"
        checked={ tabs.advanced }
      >
        <DataTag id={ id } tag={ tag } onChange={ onChange(id, 'tag') } />
      </SettingsTab>

      {/*<SettingsTab*/}
      {/*  id="lastname-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="lastName" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}