import React from 'react'
import { useDispatch } from 'react-redux'

import LabelSVG from '@epicformbuilder/admin/images/settings/label.svg?react'
import PlaceholderSVG from '@epicformbuilder/admin/images/settings/placeholder.svg?react'

import { updateActionProperty } from '@epicformbuilder/admin/data'
import SettingsTab from '@epicformbuilder/admin/editor/components/SettingsTab'

import { serviceName } from './services'
import useSiteSpamCheck, { hasKeys } from './useSiteSpamCheck'

interface SpamCheckSettingsProps {
  id: string
  label: string
  message?: string
}

/** Settings of the Spam check action. The keys are the site's, in Settings → Spam protection. */
export default function SpamCheck( { id, label, message = '' }: SpamCheckSettingsProps ) {
  const dispatch = useDispatch()
  const site = useSiteSpamCheck()

  const update = ( property: string, value: unknown ) => dispatch( updateActionProperty( id, property, value ) )

  return (
    <div className="tabs">
      <SettingsTab id="spamcheck-settings-general" label="general" checked={ true }>
        <div className="component-settings__section">
          <div className="component-settings__row">
            <div className="component-settings__description">
              <strong>{ hasKeys( site ) ? `Checked by ${ serviceName( site.service ) }` : 'No spam check keys yet' }</strong>
              { '. ' }
              The keys are the same for every form, in{ ' ' }
              <a href="#/settings" target="_blank" rel="noopener noreferrer">Settings → Spam protection</a>.
            </div>
          </div>
        </div>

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
              onChange={ event => update( 'label', event.target.value ) }
            />
            <div className="component-settings__description">
              Names this check in the form editor. Your visitors don’t see it.
            </div>
          </div>
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <label className="component-settings__title" htmlFor={ `${ id }-message` }>
              <PlaceholderSVG/>
              Message while checking
            </label>
          </div>
          <div className="component-settings__row">
            <input
              id={ `${ id }-message` }
              type="text"
              className="input-default input-default_dark"
              value={ message }
              placeholder="Checking for spam…"
              onChange={ event => update( 'message', event.target.value ) }
            />
            <div className="component-settings__description">
              Shown while the check runs after Submit, before your Processing message.
            </div>
          </div>
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row">
            <div className="component-settings__description">
              Visitors never see a check. Entries the check doubts go to Spam; nobody is refused.
            </div>
          </div>
        </div>
      </SettingsTab>
    </div>
  )
}
