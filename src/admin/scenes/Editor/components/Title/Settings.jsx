import React from 'react'
import { useDispatch } from 'react-redux'

import { updateComponentProperty } from '@epicformbuilder/admin/data'
import { SettingsTab, Label, Hint, HelpCenter } from '@epicformbuilder/admin/editor/components'

export default function Title({ id, label, showLabel, hint, showHint }) {

  const tabs = {
    general: true,
    help: true
  }

  const dispatch = useDispatch()

  const onChange = (id, property) => event => {
    const booleanProperties = ['showLabel', 'showHint'];
    const value = 0 <= booleanProperties.indexOf(property)
      ?event.target.checked
      :event.target.value
    dispatch(updateComponentProperty(id, property, value))
  }

  return (
    <div className="tabs">

      <SettingsTab
        id="title-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label htmlId="title" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange } />
        <Hint htmlId="title" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange } />
      </SettingsTab>

      {/*<SettingsTab*/}
      {/*  id="title-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="title" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}