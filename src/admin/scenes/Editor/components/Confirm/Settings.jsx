import React, { useRef } from 'react'
import { useDispatch } from 'react-redux'

import PlaceholderSVG from '@epicformbuilder/admin/images/settings/placeholder.svg?react'

import { updateComponentProperty } from '@epicformbuilder/admin/data'
import { SettingsTab, DataTag, Label, Placeholder, Hint, Required, HelpCenter } from '@epicformbuilder/admin/editor/components'
import QuillEditor from '../QuillEditor'

export default function Confirm ({
  id, label, showLabel, legal, confirm, hint,
  showHint, tag, required, errorEmptyData
}) {

  const tabs = {
    general: true,
    validation: true,
    advanced: true,
    help: true
  }

  const dispatch = useDispatch()

  const quillRef = useRef()

  const onChange = ( id, property ) => event => {
    const booleanProperties = ['showLabel', 'showHint'];
    const value = 0 <= booleanProperties.indexOf( property )
      ?event.target.checked
      :event.target.value
    dispatch( updateComponentProperty( id, property, value ) )
  }

  return (
    <div className="tabs">

      <SettingsTab
        id="confirm-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label htmlId="confirm" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange } />
        {/* LEGAL SETTINGS */}
        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <div className="component-settings__title">
              <PlaceholderSVG/>
              Legal text
            </div>
          </div>
          <div className="component-settings__row">
            <QuillEditor
              key={ `quill_settings_editor_${id}` }
              ref={ quillRef }
              className="custom-quill-dark"
              readOnly={ false }
              defaultValue={ legal || '' }
              onChange={ onChange( id, 'legal' ) }
            />
            <div className="component-settings__description">
              Enter hint text below the input.
            </div>
          </div>
        </div>
        {/* CONFIRM SETTINGS */}
        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <div className="component-settings__title">
              <PlaceholderSVG/>
              Confirm text
            </div>
          </div>
          <div className="component-settings__row">
            <input
              type="text"
              className="input-default input-default_dark"
              value={ confirm }
              onChange={ onChange(id, 'confirm') }
            />
            <div className="component-settings__description">
              Enter hint text below the input.
            </div>
          </div>
        </div>
        <Hint htmlId="confirm" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="confirm-settings-validation"
        label="validation and error messages"
        checked={ tabs.validation }
      >
        <Required htmlId="confirm" id={ id } required={ required } errorEmptyData={ errorEmptyData } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="confirm-settings-advanced"
        label="advanced"
        checked={ tabs.advanced }
      >
        <DataTag id={ id } tag={ tag } onChange={ onChange(id, 'tag') } />
      </SettingsTab>

      {/*<SettingsTab*/}
      {/*  id="confirm-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="confirm" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}
