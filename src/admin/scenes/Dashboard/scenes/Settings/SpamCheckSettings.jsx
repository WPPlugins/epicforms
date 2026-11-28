import React, { useEffect, useState } from 'react'

import { saveSpamCheck } from '../../../../services/api'
import { setSpamCheck } from '../../../../data/spamCheck'
import { SPAM_CHECK_SERVICES, serviceName } from '../../../Editor/components/SpamCheck/services'
import { spamCheckProblem, needsNoneConfirmation, noneConfirmation, savedMessage } from './spamCheckForm'
import { tokenForKeys } from './confirmKeys'

const label = { display: 'block', fontSize: 13, fontWeight: 500, marginBottom: 4 }
const field = { width: '100%', maxWidth: 420, fontSize: 14, padding: '6px 8px', border: '1px solid #cbd5e1', borderRadius: 6, boxSizing: 'border-box' }
const row = { marginTop: 12 }
const note = { fontSize: 12, color: '#94a3b8', marginTop: 4 }
const button = { fontSize: 13, padding: '6px 14px', borderRadius: 6, border: '1px solid #3b82f6', background: '#3b82f6', color: '#fff', cursor: 'pointer' }
const quiet = { ...button, background: '#fff', color: '#3b82f6' }
// The Settings page hides native selects (`#epicforms .settings select`, for an old custom select): show this one.
const select = { ...field, display: 'block', appearance: 'auto', minHeight: 36 }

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
    <div style={{ marginTop: 20 }}>
      <div className="settings__title" style={{ fontSize: 14, marginBottom: 4 }}>
        Spam check
      </div>

      <div style={ row }>
        <label style={ label } htmlFor="epicforms-spam-check-service">Spam check service</label>
        <select
          id="epicforms-spam-check-service"
          style={ select }
          value={ draft.service }
          disabled={ saving }
          onChange={ e => change( 'service', e.target.value ) }
        >
          <option value="">None</option>
          { SPAM_CHECK_SERVICES.map( s => <option key={ s.slug } value={ s.slug }>{ s.name }</option> ) }
        </select>
      </div>

      { service && <>
        <div style={ row }>
          <label style={ label } htmlFor="epicforms-spam-check-site-key">Site key</label>
          <input
            id="epicforms-spam-check-site-key"
            type="text"
            autoComplete="off"
            style={ field }
            value={ draft.siteKey }
            disabled={ saving }
            onChange={ e => change( 'siteKey', e.target.value ) }
          />
        </div>

        <div style={ row }>
          <label style={ label } htmlFor="epicforms-spam-check-secret">Secret key</label>
          { secretSaved && ! replacing
            ? <div style={{ display: 'flex', alignItems: 'center', gap: 8, fontSize: 14 }}>
                <span>Saved</span>
                <button type="button" style={ quiet } disabled={ saving } onClick={ () => { setReplacing( true ); setResult( null ) } }>Replace</button>
              </div>
            : <input
                id="epicforms-spam-check-secret"
                type="password"
                autoComplete="new-password"
                style={ field }
                value={ draft.secret }
                disabled={ saving }
                onChange={ e => change( 'secret', e.target.value ) }
              /> }
          <div style={ note }>Only your site uses it, to check each entry with { service.name }. It is never shown again.</div>
        </div>

        { 'recaptcha' === draft.service &&
          <div style={ row }>
            <label style={ label } htmlFor="epicforms-spam-check-threshold">Score needed</label>
            <input
              id="epicforms-spam-check-threshold"
              type="number"
              min="0"
              max="1"
              step="0.1"
              style={{ ...field, maxWidth: 100 }}
              value={ draft.threshold }
              disabled={ saving }
              onChange={ e => change( 'threshold', e.target.value ) }
            />
            <div style={ note }>Google scores every visitor from 0.0 (very likely a bot) to 1.0 (very likely a person). Entries below this go to Spam. 0.5 suits most sites.</div>
          </div> }

        <div style={ note }>
          { service.keysWhere }{ ' ' }
          <a href={ service.keysUrl } target="_blank" rel="noopener noreferrer">Get your keys</a>
        </div>
      </> }

      { confirming
        ? <div role="alert" style={{ ...row, padding: 12, border: '1px solid #fbbf24', background: '#fffbeb', borderRadius: 6, fontSize: 13, maxWidth: 520 }}>
            { noneConfirmation( saved.formsUsing ) }
            <div style={{ display: 'flex', gap: 8, marginTop: 8 }}>
              <button type="button" style={ button } onClick={ () => void send() }>Remove keys</button>
              <button type="button" style={ quiet } onClick={ () => setConfirming( false ) }>Cancel</button>
            </div>
          </div>
        : <div style={{ ...row, display: 'flex', alignItems: 'center', gap: 12 }}>
            <button type="button" style={ button } disabled={ saving } onClick={ onSave }>{ 'checking' === saving ? 'Checking keys…' : saving ? 'Saving…' : 'Save' }</button>
            { result &&
              <span role="status" style={{ fontSize: 13, color: result.ok ? '#16a34a' : '#ef4444' }}>{ result.text }</span> }
          </div> }

      <div style={{ ...note, marginTop: 8 }}>
        Forms use this only where you add the Spam check action. Entries the check doubts go to Spam; nobody is refused.
      </div>
    </div>
  )
}
