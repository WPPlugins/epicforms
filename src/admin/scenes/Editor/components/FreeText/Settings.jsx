import React, { useRef } from 'react'
import { useDispatch } from 'react-redux'

import { updateComponentProperty } from '@epicformbuilder/admin/data'
import PlaceholderSVG from '@epicformbuilder/admin/images/settings/placeholder.svg?react'
import { SettingsTab, Label, Hint, HelpCenter } from '@epicformbuilder/admin/editor/components'
import QuillEditor from '@epicformbuilder/common/components/QuillEditor'

export default function FreeText ({ id, label, showLabel, text, hint, showHint }) {

  const tabs = {
    general: true,
    help: true
  }

  const dispatch = useDispatch()

  const quillRef = useRef()

  const onChange = (id, property) => event => {
    const booleanProperties = ['showLabel', 'showHint'];
    const value = 0 <= booleanProperties.indexOf( property )
      ?event.target.checked
      :event.target.value
    dispatch( updateComponentProperty( id, property, value ) )
  }

  return (
    <div className="tabs">

      <SettingsTab
        id="freetext-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label htmlId="freetext" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange } />
        {/* TEXT SETTINGS */}
        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <div className="component-settings__title">
              <PlaceholderSVG/>
              Text
            </div>
          </div>
          <div className="component-settings__row">
            <QuillEditor
              ref={ quillRef }
              className="custom-quill-dark"
              readOnly={ false }
              defaultValue={ text || '' }
              onChange={ value => onChange( id, 'text' )( { target: { value } } ) }
            />
            <div className="component-settings__description">
              Enter hint text below the input.
            </div>
          </div>
        </div>
        <Hint htmlId="freetext" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange } />
      </SettingsTab>

      {/*<SettingsTab*/}
      {/*  id="freetext-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="freeText" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}
