import React from 'react'
import { useDispatch } from 'react-redux'
import { InputMask } from 'primereact/inputmask'

import PlaceholderSVG from '@epicformbuilder/admin/images/settings/placeholder.svg?react'

import { updateComponentProperty } from '@epicformbuilder/admin/data'
import { SettingsTab, DataTag, Label, Hint, Required, HelpCenter } from '@epicformbuilder/admin/editor/components'

export default function Phone ({
  id, label, showLabel, mask, placeholder,
  hint, showHint, tag, required, errorEmptyData, errorWrongData
}) {

  const tabs = {
    general: true,
    validation: false,
    advanced: false,
    help: true
  }

  const dispatch = useDispatch()

  const onChange = (id, property) => event => {
    const booleanProperties = ['showLabel', 'showHint', 'alwaysShowMask', 'required'];
    const value = 0 <= booleanProperties.indexOf(property)
      ?event.target.checked
      :event.target.value
    dispatch(updateComponentProperty(id, property, value))
  }

  return (
    <div className="tabs">

      <SettingsTab
        id="phone-settings-general"
        label="general"
        checked={ tabs.general }
      >
        <Label htmlId="phone" id={ id } showLabel={ showLabel } label={ label } onChange={ onChange } />
        {/* PHONE MASK SETTINGS */}
        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <div className="component-settings__title">
              <PlaceholderSVG/>
              Mask
            </div>
          </div>
          <div className="component-settings__row">
            <input
              type="text"
              className="input-default input-default_dark"
              value={ mask }
              onChange={ onChange( id, 'mask' ) }
            />
            <div className="component-settings__description">
              Mask format can be a combination of the following definitions; a for alphabetic characters, 9 for numeric characters and * for alphanumeric characters. In addition, formatting characters like ( , ) , - are also accepted.
            </div>
          </div>
        </div>
        {/* PHONE PLACEHOLDER SETTINGS */}
        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <div className="component-settings__title">
              <PlaceholderSVG/>
              Placeholder
            </div>
          </div>
          <div className="component-settings__row">
            <InputMask
              mask={ mask }
              value={ placeholder }
              onChange={ onChange( id, 'placeholder' ) }
              className="input-default input-default_dark"
            />
            <div className="component-settings__description">
              Usually, a placeholder is a sample of what kind of input you expect.
            </div>
          </div>
        </div>
        <Hint htmlId="phone" id={ id } showHint={ showHint } hint={ hint } onChange={ onChange } />
      </SettingsTab>

      <SettingsTab
        id="phone-settings-validation"
        label="validation and error messages"
        checked={ tabs.validation }
      >
        <Required htmlId="phone" id={ id } required={ required } errorEmptyData={ errorEmptyData } onChange={ onChange } />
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
        id="phone-settings-advanced"
        label="advanced"
        checked={ tabs.advanced }
      >
        <DataTag id={ id } tag={ tag } onChange={ onChange(id, 'tag') } />
      </SettingsTab>

      {/*<SettingsTab*/}
      {/*  id="phone-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="phone" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}
