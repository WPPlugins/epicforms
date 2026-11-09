import React from 'react'
import { useDispatch } from 'react-redux'

import LabelSVG from '@epicformbuilder/admin/images/settings/label.svg?react'
import PlaceholderSVG from '@epicformbuilder/admin/images/settings/placeholder.svg?react'

import { updateActionProperty } from '@epicformbuilder/admin/data'
import SettingsTab from '@epicformbuilder/admin/editor/components/SettingsTab'
import { isSafeRedirect } from '@epicformbuilder/common/services/SafeRedirect'

interface RedirectSettingsProps {
  id: string
  label: string
  url: string
}

export default function Redirect( { id, label, url }: RedirectSettingsProps ) {
  const dispatch = useDispatch()

  const update = ( property: string, value: unknown ) => dispatch( updateActionProperty( id, property, value ) )
  const onText = ( property: string ) => ( event: React.ChangeEvent<HTMLInputElement> ) => update( property, event.target.value )

  return (
    <div className="tabs">
      <SettingsTab id="redirect-settings-general" label="general" checked={ true }>
        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <label className="component-settings__title" htmlFor={ `${ id }-label` }>
              <LabelSVG/>
              Label
            </label>
          </div>
          <div className="component-settings__row">
            <input
              id={ `${ id }-label` }
              type="text"
              className="input-default input-default_dark"
              value={ label }
              onChange={ onText( 'label' ) }
            />
            <div className="component-settings__description">
              Names this redirect in the form editor. Your visitor doesn’t see it.
            </div>
          </div>
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <label className="component-settings__title" htmlFor={ `${ id }-url` }>
              <PlaceholderSVG/>
              Redirect URL
            </label>
          </div>
          <div className="component-settings__row">
            {
              url && ! isSafeRedirect( url ) &&
              <span className="input-error">
                Enter a full address starting with https:// or http://
              </span>
            }
            <input
              id={ `${ id }-url` }
              type="url"
              className="input-default input-default_dark"
              placeholder="https://"
              value={ url ?? '' }
              onChange={ onText( 'url' ) }
            />
            <div className="component-settings__description">
              The page your visitor goes to after they submit the form. If a form has several Redirects,
              the first one in the Actions list that applies is used.
            </div>
          </div>
        </div>
      </SettingsTab>
    </div>
  )
}
