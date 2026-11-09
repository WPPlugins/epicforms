import React, { useRef, useState } from 'react'
import { useDispatch, useSelector } from 'react-redux'

import LabelSVG from '@epicformbuilder/admin/images/settings/label.svg?react'
import PlaceholderSVG from '@epicformbuilder/admin/images/settings/placeholder.svg?react'

import { updateActionProperty, getTypeTagsSelector, getFormSelector } from '@epicformbuilder/admin/data'
import SettingsTab from '@epicformbuilder/admin/editor/components/SettingsTab'

import { testAlert } from '../../../../services/api'
import { alertProvider, settingsProblem } from './providers'

interface AlertSettingsProps {
  id: string
  component: string
  label: string
  botToken?: string
  chatId?: string
  webhookUrl?: string
  message?: string
}

// Compact chips: the settings panel styles every button in a row as a full-width bar.
const TAG_STYLE: React.CSSProperties = { width: 'auto', height: 'auto', padding: '2px 10px', margin: '0 4px 4px 0', borderRadius: 5 }

type TestState = { status: 'idle' | 'sending' | 'sent' | 'failed', text: string }

/** Settings of a Telegram, Slack or Discord alert, with setup steps and a test button. */
export default function Alert( { id, component, label, botToken = '', chatId = '', webhookUrl = '', message = '' }: AlertSettingsProps ) {
  const dispatch = useDispatch()
  const provider = alertProvider( component )
  const name = provider?.name ?? component
  const tags: string[] = [ ...useSelector( getTypeTagsSelector as any ) as string[], 'submission' ]
  const formTitle: string = useSelector( ( state: any ) => ( getFormSelector as any )( state )?.title ?? '' )
  // Where the cursor was in the message before a tag button took the focus.
  const caret = useRef<{ start: number, end: number } | null>( null )
  const [ test, setTest ] = useState<TestState>( { status: 'idle', text: '' } )

  const update = ( property: string, value: unknown ) => dispatch( updateActionProperty( id, property, value ) )
  const onSecret = ( property: string ) => ( event: React.ChangeEvent<HTMLInputElement> ) => {
    update( property, event.target.value.trim() )
    setTest( { status: 'idle', text: '' } )
  }

  const settings = { component, botToken, chatId, webhookUrl }
  const problem = settingsProblem( settings )

  /** Puts `#tag` where the cursor last was in the message, or at its end. */
  const insertTag = ( tag: string ) => {
    const start = Math.min( caret.current?.start ?? message.length, message.length )
    const end = Math.min( caret.current?.end ?? message.length, message.length )
    const before = message.slice( 0, start )
    const spacer = before && ! /\s$/.test( before ) ? ' ' : ''
    update( 'message', `${ before }${ spacer }#${ tag }${ message.slice( end ) }` )
  }

  const sendTest = () => {
    if ( problem || 'sending' === test.status ) return
    setTest( { status: 'sending', text: 'Sending…' } )
    const secrets = 'Telegram' === component ? { botToken, chatId } : { webhookUrl }
    testAlert( { component, ...secrets, formTitle } )
      .then( ( body: any ) => setTest( { status: 'sent', text: body?.message || `${ name } accepted the test message.` } ) )
      .catch( ( body: any ) => setTest( { status: 'failed', text: body?.message || 'The test message couldn’t be sent.' } ) )
  }

  return (
    <div className="tabs">
      <SettingsTab id={ `${ component.toLowerCase() }-alert-settings-general` } label="general" checked={ true }>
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
              Names this alert in the form editor and in each entry’s status list. Your visitors don’t see it.
            </div>
          </div>
        </div>

        { 'telegram' === provider?.kind
          ? <>
            <div className="component-settings__section">
              <div className="component-settings__row-flex">
                <label className="component-settings__title" htmlFor={ `${ id }-bot-token` }>
                  <PlaceholderSVG/>
                  Bot token
                </label>
              </div>
              <div className="component-settings__row">
                <input
                  id={ `${ id }-bot-token` }
                  type="password"
                  autoComplete="off"
                  className="input-default input-default_dark"
                  value={ botToken }
                  onChange={ onSecret( 'botToken' ) }
                />
                <div className="component-settings__description">
                  From @BotFather. Keep it private: it controls your bot. It is never shown on your form.
                </div>
              </div>
            </div>
            <div className="component-settings__section">
              <div className="component-settings__row-flex">
                <label className="component-settings__title" htmlFor={ `${ id }-chat-id` }>
                  <PlaceholderSVG/>
                  Chat ID
                </label>
              </div>
              <div className="component-settings__row">
                <input
                  id={ `${ id }-chat-id` }
                  type="text"
                  autoComplete="off"
                  className="input-default input-default_dark"
                  value={ chatId }
                  onChange={ onSecret( 'chatId' ) }
                />
                <div className="component-settings__description">
                  The chat the bot posts to, such as -1001234567890, or a public channel’s @username.
                </div>
              </div>
            </div>
          </>
          : <div className="component-settings__section">
            <div className="component-settings__row-flex">
              <label className="component-settings__title" htmlFor={ `${ id }-webhook-url` }>
                <PlaceholderSVG/>
                Webhook link
              </label>
            </div>
            <div className="component-settings__row">
              <input
                id={ `${ id }-webhook-url` }
                type="password"
                autoComplete="off"
                className="input-default input-default_dark"
                value={ webhookUrl }
                onChange={ onSecret( 'webhookUrl' ) }
              />
              <div className="component-settings__description">
                Starts with { provider?.urlStart }. Keep it private: anyone with it can post to your channel. It is never shown on your form.
              </div>
            </div>
          </div> }

        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <label className="component-settings__title" htmlFor={ `${ id }-message` }>
              <PlaceholderSVG/>
              Message
            </label>
          </div>
          <div className="component-settings__row">
            <textarea
              id={ `${ id }-message` }
              onSelect={ event => { caret.current = { start: event.currentTarget.selectionStart, end: event.currentTarget.selectionEnd } } }
              rows={ 4 }
              className="input-default input-default_dark"
              placeholder="Leave empty to send the first five answers"
              value={ message }
              onChange={ event => update( 'message', event.target.value ) }
            />
            <div className="component-settings__description">
              Every alert starts with your form’s title and ends with a link to the entry. In between, write what you want to see, using the tags below for answers; #submission adds every answer. Leave it empty to send the first five answers.
            </div>
            <div className="component-settings__tags">
              { tags.map( tag =>
                <button key={ tag } type="button" className="component-settings__tag" style={ TAG_STYLE } title={ `Add #${ tag } to the message` } onClick={ () => insertTag( tag ) }>#{ tag }</button>
              ) }
            </div>
          </div>
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row">
            <button
              type="button"
              style={ problem || 'sending' === test.status ? { opacity: 0.5, cursor: 'default' } : undefined }
              disabled={ !! problem || 'sending' === test.status }
              onClick={ sendTest }
            >
              Send test message
            </button>
            <div className="component-settings__description" role="status" aria-live="polite">
              { problem
                ? `To send a test message, ${ problem.charAt( 0 ).toLowerCase() + problem.slice( 1 ) }`
                : ( test.text || `Sends a test message to your ${ provider?.where ?? name } with these settings, published or not.` ) }
            </div>
          </div>
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row">
            <div className="component-settings__title">How to set it up</div>
            <ol className="component-settings__description" style={ { listStyle: 'decimal', paddingLeft: 18, margin: '8px 0' } }>
              { ( provider?.steps ?? [] ).map( ( step, i ) =>
                <li key={ i }>
                  { step.text }
                  { step.link && <> <a href={ step.link.href } target="_blank" rel="noopener noreferrer">{ step.link.label }</a></> }
                </li>
              ) }
            </ol>
            <div className="component-settings__description">
              Alerts go out when an entry arrives, never for suspected spam. Each entry’s page shows whether its alerts were sent, with a Resend button.
            </div>
          </div>
        </div>
      </SettingsTab>
    </div>
  )
}
