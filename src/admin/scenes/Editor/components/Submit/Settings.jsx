import React from 'react'
import { useDispatch } from 'react-redux'

import { updateComponentProperty } from '@epicformbuilder/admin/data'
import { SettingsTab, Label } from '@epicformbuilder/admin/editor/components'

export default function Submit ({ id, label }) {

  const tabs = {
    general: true,
  }

  const dispatch = useDispatch()

  const onChange = (id, property) => event => {
    dispatch(updateComponentProperty(id, property, event.target.value))
  }

  return (
    <div className="tabs">

      <SettingsTab
        id="submit-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label
          htmlId="submit" id={ id } label={ label } onChange={ onChange }
          title="Button text" description="The text on the form’s submit button."
        />
      </SettingsTab>

    </div>
  )
}