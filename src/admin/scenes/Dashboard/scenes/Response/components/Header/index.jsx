import React, { useState } from 'react'
import { userTime } from '../../../../../../services/time'
import { markSpam, notSpam } from '../../../../../../services/api'
import { spamReasonLabel, uncheckedLabel } from '../../../components/SubmissionsFolder/spam'
import { smallButton } from '../../../components/SubmissionsFolder'
import { AddonEntryActions } from '../../../../../../components/AddonSlots'

/* Mark as spam (an inbox entry with no payment) or Not spam (a spam entry). */
export function SpamControls ({ uid, spam, unchecked = null, canMarkSpam, onSpamChange }) {
  const [ busy, setBusy ] = useState( false )
  const [ notice, setNotice ] = useState( '' )

  const run = ( request, change, message ) => e => {
    e.preventDefault()
    if ( busy ) return
    setBusy( true )
    request( uid )
      .then( body => {
        onSpamChange( change )
        setNotice( message( body ) )
      } )
      .catch( error => setNotice( error?.message || 'Something went wrong. Please try again.' ) )
      .finally( () => setBusy( false ) )
  }

  return (
    <div className="response__spam" style={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-end', gap: 6 }}>
      { spam &&
        <div style={{ fontSize: 13, color: '#b45309' }}>
          In spam: { spamReasonLabel( spam.reason ) }
          { spam.filesKept ? '. Its uploaded files couldn\'t be removed.' : '' }
        </div> }
      { ! spam && unchecked &&
        <div style={{ fontSize: 13, color: '#b45309', maxWidth: 360, textAlign: 'right' }}>{ uncheckedLabel( unchecked ) }</div> }
      { spam
        ? <button type="button" style={ smallButton } disabled={ busy } onClick={ run(
            notSpam,
            { spam: null, canMarkSpam: true },
            body => body?.message || ( body?.notified
              ? 'Moved to the inbox. Its notifications and integrations have run now.'
              : 'Moved to the inbox.' )
          ) }>Not spam</button>
        : canMarkSpam &&
          <button type="button" style={ smallButton } disabled={ busy } onClick={ run(
            markSpam,
            { spam: { reason: 'manual', filesKept: false }, canMarkSpam: false, unchecked: null },
            () => 'Moved to spam. Anything already sent for this entry stays sent.'
          ) }>Mark as spam</button> }
      { notice && <div role="status" style={{ fontSize: 13, color: '#334155', maxWidth: 360, textAlign: 'right' }}>{ notice }</div> }
    </div>
  )
}

export default function Header ({ response, onSpamChange = () => {} }) {

  const field = Object.values(response.fields).find(field => 'FullName' === field.component)
  const name = field ? field.value : ''

  const date = userTime({
    timestamp: response.createdUTC,
    timezone: window.__EPICFORMBUILDER__.__USER__.settings.timezone,
    format: 'dd MMM, yyyy'
  })

  const time = userTime({
    timestamp: response.createdUTC,
    timezone: window.__EPICFORMBUILDER__.__USER__.settings.timezone,
    format: 'HH:mm'
  })

  return (
    <div className="block">
      <div className="title-page__section">
        <div className="title-page__item">
          <div className="top-title">
            { name }
          </div>
          <div className="response__contact-info">
            <span>Submission from { date }</span>
            <span>{ time }</span>
          </div>
          { response.submittedBy &&
            <div className="response__contact-info response__submitted-by">
              <span>
                Submitted by { response.submittedBy.url
                  ? <a href={ response.submittedBy.url }>{ response.submittedBy.name }</a>
                  : response.submittedBy.name }
              </span>
            </div> }
        </div>
        <div className="title-page__item" style={{ display: 'flex', alignItems: 'flex-start', gap: 12 }}>
          <div className="btn btn__green">{/*show*/}
            free
          </div>
          <AddonEntryActions
            uid={ response.uid }
            form={ { title: response.form?.title ?? '' } }
            createdUTC={ response.createdUTC ?? null }
            spam={ response.spam ?? null }
          />
          { response.overLimit &&
            <div className="response__over-limit" style={{ fontSize: 13, color: '#b45309', border: '1px solid #b45309', borderRadius: 4, padding: '2px 8px' }}>
              { response.overLimitPaid ? 'Accepted over the limit (paid)' : 'Accepted over the limit' }
            </div> }
          <SpamControls
            uid={ response.uid }
            spam={ response.spam }
            unchecked={ response.unchecked }
            canMarkSpam={ response.canMarkSpam }
            onSpamChange={ onSpamChange }
          />
        </div>
      </div>
    </div>
  )
}