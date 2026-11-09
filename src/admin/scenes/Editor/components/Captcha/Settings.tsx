import React from 'react'
import { useDispatch } from 'react-redux'
import ReactSelect from 'react-select'

import LabelSVG from '@epicformbuilder/admin/images/settings/label.svg?react'
import PlaceholderSVG from '@epicformbuilder/admin/images/settings/placeholder.svg?react'

import { updateActionProperty } from '@epicformbuilder/admin/data'
import SettingsTab from '@epicformbuilder/admin/editor/components/SettingsTab'

import { captchaProvider } from './providers'

interface CaptchaSettingsProps {
  id: string
  component: string
  label: string
  siteKey?: string
  siteSecret?: string
  threshold?: number | string
}

type Option = { value: string, label: string }

const THRESHOLDS: Option[] = Array.from( { length: 11 }, ( _, i ) => ( i / 10 ).toFixed( 1 ) ).map( value => ( { value, label: value } ) )

/** Settings of a Turnstile, hCaptcha or reCAPTCHA v3 action. */
export default function Captcha( { id, component, label, siteKey = '', siteSecret = '', threshold = 0.5 }: CaptchaSettingsProps ) {
  const dispatch = useDispatch()
  const provider = captchaProvider( component )
  const name = provider?.name ?? component

  const update = ( property: string, value: unknown ) => dispatch( updateActionProperty( id, property, value ) )
  const onText = ( property: string ) => ( event: React.ChangeEvent<HTMLInputElement> ) => update( property, event.target.value.trim() )

  const current = Number( threshold ?? 0.5 ).toFixed( 1 )

  return (
    <div className="tabs">
      <SettingsTab id={ `${ component.toLowerCase() }-settings-general` } label="general" checked={ true }>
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
            <label className="component-settings__title" htmlFor={ `${ id }-site-key` }>
              <PlaceholderSVG/>
              Site key
            </label>
          </div>
          <div className="component-settings__row">
            <input
              id={ `${ id }-site-key` }
              type="text"
              autoComplete="off"
              className="input-default input-default_dark"
              value={ siteKey }
              onChange={ onText( 'siteKey' ) }
            />
            <div className="component-settings__description">
              The public key from { name }. { provider?.keysWhere }
              { provider && <> <a href={ provider.keysUrl } target="_blank" rel="noopener noreferrer">Get your keys</a></> }
            </div>
          </div>
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <label className="component-settings__title" htmlFor={ `${ id }-secret` }>
              <PlaceholderSVG/>
              Secret key
            </label>
          </div>
          <div className="component-settings__row">
            <input
              id={ `${ id }-secret` }
              type="password"
              autoComplete="off"
              className="input-default input-default_dark"
              value={ siteSecret }
              onChange={ onText( 'siteSecret' ) }
            />
            <div className="component-settings__description">
              The private key from { name }. Your site uses it to check each visitor with { name }; it is never shown on your form.
            </div>
          </div>
        </div>

        { 'ReCaptchaV3' === component &&
          <div className="component-settings__section">
            <div className="component-settings__row-flex">
              <label className="component-settings__title" htmlFor={ `${ id }-threshold` }>
                <PlaceholderSVG/>
                Threshold
              </label>
            </div>
            <div className="component-settings__row">
              <div className="component-settings__custom_select">
                <ReactSelect<Option>
                  inputId={ `${ id }-threshold` }
                  className="react-select"
                  classNamePrefix="select"
                  isSearchable={ false }
                  options={ THRESHOLDS }
                  value={ THRESHOLDS.find( option => option.value === current ) ?? null }
                  onChange={ option => option && update( 'threshold', parseFloat( option.value ) ) }
                />
              </div>
              <div className="component-settings__description">
                Google scores every visitor from 0.0 (very likely a bot) to 1.0 (very likely a person). Submissions scoring below this go to your Spam folder. 0.5 suits most sites.
              </div>
            </div>
          </div> }

        <div className="component-settings__section">
          <div className="component-settings__row">
            <div className="component-settings__description">
              Nobody is turned away. Submissions that fail the check go to your Spam folder, where you can review them. Visitors whose browser blocks { name } can still submit, and their entries go to Spam too. If { name } can’t be reached or reports a problem with your keys, entries go to your inbox, marked as not checked.
            </div>
          </div>
        </div>
      </SettingsTab>
    </div>
  )
}
