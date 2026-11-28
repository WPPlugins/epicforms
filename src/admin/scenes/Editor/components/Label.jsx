import React from 'react'
import LabelSVG from '@epicformbuilder/admin/images/settings/label.svg?react'

/* `title` / `description` replace the field wording for a component whose
   label isn't a field label (a button, an action's name). */
export default function Label ({
  htmlId, id, showLabel, label, onChange,
  title = 'Show label',
  description = 'This text is shown as the field’s label in the form.',
}) {
  return (
    /*LABEL SETTINGS*/
    <div className="component-settings__section">
      <div className="component-settings__row-flex">
        <div className="component-settings__title">
          <LabelSVG/>
          { title }
        </div>
        {
          'undefined' !== typeof showLabel &&
          <div className="switch__container">
            <label className="switch" htmlFor={ `${ htmlId }-settings-show-label` }>
              <input
                id={ `${ htmlId }-settings-show-label` }
                type="checkbox"
                checked={ showLabel }
                onChange={ onChange(id, 'showLabel') }
              />
              <div className="slider round"/>
            </label>
          </div>
        }
      </div>
      <div className="component-settings__row">
        <input
          type="text"
          className="input-default input-default_dark"
          value={ label }
          onChange={ onChange(id, 'label') }
        />
        <div className="component-settings__description">
          { description }
        </div>
      </div>
    </div>
  )
}
