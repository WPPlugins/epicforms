import React, { useEffect, useState } from 'react'

import { saveSpamCheck } from '../../../../services/api'
import { setSpamCheck } from '../../../../data/spamCheck'
import { SPAM_CHECK_SERVICES, serviceName } from '../../../Editor/components/SpamCheck/services'
import { spamCheckProblem, needsNoneConfirmation, noneConfirmation, savedMessage } from './spamCheckForm'
import { tokenForKeys } from './confirmKeys'
import { Button } from '../../../../components/Kit'

const EMPTY = { service: '', siteKey: '', threshold: 0.5, hasSecret: false, formsUsing: 0 }

/**
 * The site's spam check keys, in Settings → Spam protection: one service and
 * one set of keys for every form with the Spam check action. The secret is
 * never shown again once saved.
 *
 * @param {{ saved?: object }} props `spam_check` from the settings read.
 */
export default function SpamCheckSettings ( { saved: initial } ) {
  const [ saved, setSaved ] = useState( { ...EMPTY, ...( initial ?? {} ) } )
  const [ draft, setDraft ] = useState( { service: '', siteKey: '', secret: '', threshold: 0.5 } )
  const [ replacing, setReplacing ] = useState( false )
  const [ saving, setSaving ] = useState( false )
  const [ confirming, setConfirming ] = useState( false )
  const [ result, setResult ] = useState( null )

  useEffect( () => {
    const next = { ...EMPTY, ...( initial ?? {} ) }
    setSaved( next )
    setDraft( { service: next.service, siteKey: next.siteKey, secret: '', threshold: next.threshold } )
    setReplacing( false )
  }, [ initial ] )

  const secretSaved = saved.hasSecret && saved.service === draft.service && '' !== draft.service
  const service = SPAM_CHECK_SERVICES.find( s => s.slug === draft.service )
  const problem = spamCheckProblem( draft, secretSaved && ! replacing )

  const change = ( key, value ) => {
    setDraft( d => ( { ...d, [ key ]: value } ) )
    setResult( null )
    setConfirming( false )
  }

  async function send () {
    setSaving( true )
    setResult( null )
    setConfirming( false )

    try {
      const body = { service: draft.service, siteKey: draft.siteKey.trim(), threshold: Number( draft.threshold ) }
      if ( '' !== draft.secret.trim() ) body.secret = draft.secret.trim()

      // One real check here, in the owner's browser: the server then proves
      // the site key, this domain and the secret together.
      if ( '' !== draft.service ) {
        setSaving( 'checking' )
        const token = await tokenForKeys( draft.service, draft.siteKey )
        if ( token ) body.token = token
        setSaving( true )
      }

      const response = await saveSpamCheck( body )
      const next = { ...EMPTY, ...response.spam_check }

      setSaved( next )
      setDraft( { service: next.service, siteKey: next.siteKey, secret: '', threshold: next.threshold } )
      setReplacing( false )
      setSpamCheck( { service: next.service, siteKeySet: '' !== next.siteKey, secretSet: next.hasSecret } )

      if ( '' === next.service ) {
        setResult( { ok: true, text: 'Saved. Forms are no longer checked.' } )
      } else {
        setResult( savedMessage( response.check, serviceName( next.service ) ) )
      }
    } catch ( error ) {
      setResult( { ok: false, text: error?.message || 'The keys could not be saved.' } )
    } finally {
      setSaving( false )
    }
  }

  function onSave () {
    if ( problem ) {
      setResult( { ok: false, text: problem } )
      return
    }
    if ( needsNoneConfirmation( draft, saved ) ) {
      setConfirming( true )
      return
    }
    void send()
  }

  return (
    <>
      <label className="ef-field">
        <span>Spam check service</span>
        <select
          id="epicforms-spam-check-service"
          value={ draft.service }
          disabled={ saving }
          onChange={ e => change( 'service', e.target.value ) }
        >
          <option value="">None</option>
          { SPAM_CHECK_SERVICES.map( s => <option key={ s.slug } value={ s.slug }>{ s.name }</option> ) }
        </select>
      </label>

      { service && <>
        <label className="ef-field">
          <span>Site key</span>
          <input
            id="epicforms-spam-check-site-key"
            type="text"
            autoComplete="off"
            value={ draft.siteKey }
            disabled={ saving }
            onChange={ e => change( 'siteKey', e.target.value ) }
          />
        </label>

        <div className="ef-field">
          <label htmlFor="epicforms-spam-check-secret">Secret key</label>
          { secretSaved && ! replacing
            ? <div className="ef-settings__saved">
                <span>Saved</span>
                <Button size="sm" disabled={ saving } onClick={ () => { setReplacing( true ); setResult( null ) } }>Replace</Button>
              </div>
            : <input
                id="epicforms-spam-check-secret"
                type="password"
                autoComplete="new-password"
                value={ draft.secret }
                disabled={ saving }
                onChange={ e => change( 'secret', e.target.value ) }
              /> }
          <p className="ef-settings__note">Only your site uses it, to check each entry with { service.name }. It is never shown again.</p>
        </div>

        { 'recaptcha' === draft.service &&
          <label className="ef-field">
            <span>Score needed</span>
            <input
              id="epicforms-spam-check-threshold"
              className="ef-settings__score"
              type="number"
              min="0"
              max="1"
              step="0.1"
              value={ draft.threshold }
              disabled={ saving }
              onChange={ e => change( 'threshold', e.target.value ) }
            />
            <p className="ef-settings__note">Google scores every visitor from 0.0 (very likely a bot) to 1.0 (very likely a person). Entries below this go to Spam. 0.5 suits most sites.</p>
          </label> }

        <p className="ef-settings__note">
          { service.keysWhere }{ ' ' }
          <a className="ef-link" href={ service.keysUrl } target="_blank" rel="noopener noreferrer">Get your keys</a>
        </p>
      </> }

      { confirming
        ? <div role="alert" className="ef-settings__confirm">
            { noneConfirmation( saved.formsUsing ) }
            <div className="ef-settings__buttons">
              <Button variant="primary" onClick={ () => void send() }>Remove keys</Button>
              <Button onClick={ () => setConfirming( false ) }>Cancel</Button>
            </div>
          </div>
        : <div className="ef-settings__buttons">
            <Button variant="primary" disabled={ saving } onClick={ onSave }>{ 'checking' === saving ? 'Checking keys…' : saving ? 'Saving…' : 'Save' }</Button>
            { result &&
              <span role="status" className={ result.ok ? 'ef-settings__ok' : 'ef-settings__error' }>{ result.text }</span> }
          </div> }

      <p className="ef-settings__note">
        Forms use this only where you add the Spam check action. Entries the check doubts go to Spam; nobody is refused.
      </p>
    </>
  )
}
