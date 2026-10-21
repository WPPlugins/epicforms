import React from 'react'
import { useDispatch } from 'react-redux'

import { updateComponentProperty } from '@epicformbuilder/admin/data'
import { SettingsTab, Label, Hint, HelpCenter } from '@epicformbuilder/admin/editor/components'

export default function Subtitle ({ id, label, showLabel, hint, showHint }) {

  const tabs = {
    general: true,
    help: true
  }

  const dispatch = useDispatch()

  const onChange = (id, property) => event => {
    const booleanProperties = ['showLabel', 'showHint', 'showLine'];
    const value = 'undefined' !== typeof booleanProperties.find(field => field === property)
      ?event.target.checked
      :event.target.value
    dispatch(updateComponentProperty(id, property, value))
  }

  return (
    <div className="tabs">

      <SettingsTab
        id="subtitle-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label htmlId="subtitle" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange } />
        <Hint htmlId="subtitle" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange } />
      </SettingsTab>

      {/*<SettingsTab*/}
      {/*  id="subtitle-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="subtitle" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}