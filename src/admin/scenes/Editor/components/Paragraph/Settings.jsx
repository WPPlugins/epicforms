import React from 'react'
import { useDispatch } from 'react-redux'

import { updateComponentProperty } from '@epicformbuilder/admin/data'
import { SettingsTab, DataTag, Label, Placeholder, Hint, Required, HelpCenter } from '@epicformbuilder/admin/editor/components'
import OptionsSVG from '@epicformbuilder/admin/images/options.svg?react'

export default function Paragraph ({
  id, label, showLabel, showRich, hint, showHint, tag, required, errorEmptyData
}) {

  const tabs = {
    general: true,
    validation: false,
    advanced: false,
    help: false
  }

  const dispatch = useDispatch()

  const onChange = (id, property) => event => {
    const booleanProperties = ['showLabel', 'showRich', 'showHint', 'required'];
    const value = 0 <= booleanProperties.indexOf(property)
      ?event.target.checked
      :event.target.value
    dispatch(updateComponentProperty(id, property, value))
  }

  return (
    <div className="tabs">

      <SettingsTab
        id="paragraph-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label htmlId="paragraph" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange } />

        {/* SHOW AS RICH TEXTAREA */}
        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <div className="component-settings__title">
              <OptionsSVG/>
              Show as Rich Text Editor
            </div>
            <div className="switch__container">
              <label className="switch" htmlFor="paragraph-settings-show-rich">
                <input
                  id="paragraph-settings-show-rich"
                  type="checkbox"
                  checked={ showRich }
                  onChange={ onChange(id, 'showRich') }
                />
                <div className="slider round"/>
              </label>
            </div>
          </div>
        </div>

        <Hint htmlId="paragraph" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="paragraph-settings-validation"
        label="validation and error messages"
        checked={ tabs.validation }
      >
        <Required htmlId="paragraph" id={ id } required={ required } errorEmptyData={ errorEmptyData } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="paragraph-settings-advanced"
        label="advanced"
        checked={ tabs.advanced }
      >
        <DataTag id={ id } tag={ tag } onChange={ onChange(id, 'tag') } />
      </SettingsTab>

      {/*<SettingsTab*/}
      {/*  id="paragraph-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="paragraph" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}
