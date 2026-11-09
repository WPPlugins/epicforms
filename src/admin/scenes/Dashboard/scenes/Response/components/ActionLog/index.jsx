import React, { useState } from 'react'
import { userTime } from '../../../../../../services/time'
import { resendAction } from '../../../../../../services/api'
import { smallButton } from '../../../components/SubmissionsFolder'
import { heading, resendNotice, statusColor, statusLabel } from './status'

const when = timestamp => userTime({
  timestamp,
  timezone: window.__EPICFORMBUILDER__?.__USER__?.settings?.timezone,
  format: 'dd MMM, yyyy HH:mm'
})

/*
 * Every email of the entry (and any add-on action that reports its result),
 * with what happened to it and a Resend button for each one. Entries from
 * before email status existed have no log and show nothing.
 */
export default function ActionLog ({ uid, log, onChange = () => {} }) {
  const [ busy, setBusy ] = useState( null )
  const [ notices, setNotices ] = useState( {} )

  if ( ! log || ! Array.isArray( log.rows ) || 0 === log.rows.length ) {
    return null
  }

  const resend = actionId => e => {
    e.preventDefault()
    if ( busy ) return
    setBusy( actionId )
    resendAction( uid, actionId )
      .then( body => {
        const next = body?.actionLog || log
        onChange( next )
        const row = ( next.rows || [] ).find( r => r.actionId === actionId )
        setNotices( current => ( { ...current, [ actionId ]: resendNotice( row ) } ) )
      } )
      .catch( error => setNotices( current => ( { ...current, [ actionId ]: error?.message || 'Something went wrong. Please try again.' } ) ) )
      .finally( () => setBusy( null ) )
  }

  return (
    <div className="block response__actions" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
      <div className="top-title" style={{ fontSize: 16 }}>{ heading( log.rows ) }</div>
      { log.blocked &&
        <div className="response__actions-blocked" style={{ fontSize: 13, color: '#64748b' }}>{ log.blocked }</div> }
      <ul style={{ listStyle: 'none', margin: 0, padding: 0, display: 'flex', flexDirection: 'column', gap: 10 }}>
        { log.rows.map( row => (
          <li key={ row.actionId } className="response__action" data-status={ row.status }
              style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: 12, borderTop: '1px solid #e2e8f0', paddingTop: 10 }}>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 2, fontSize: 13 }}>
              <div>
                <strong>{ row.name }</strong>
                { row.detail ? <span style={{ color: '#64748b' }}> { row.detail }</span> : null }
                { ! row.removed && ! row.active ? <span style={{ color: '#64748b' }}> (switched off in the form)</span> : null }
              </div>
              <div>
                <span className="response__action-status" style={{ color: statusColor( row.status ), fontWeight: 600 }}>{ statusLabel( row ) }</span>
                <span style={{ color: '#64748b' }}> · { when( row.utc ) }</span>
                { row.attempts > 1 ? <span style={{ color: '#64748b' }}> · { row.attempts } attempts</span> : null }
              </div>
              { 'failed' === row.status && row.reason &&
                <div className="response__action-reason" style={{ color: '#334155', maxWidth: 560 }}>{ row.reason }</div> }
              { notices[ row.actionId ] &&
                <div role="status" style={{ color: '#334155' }}>{ notices[ row.actionId ] }</div> }
            </div>
            { row.canResend &&
              <button type="button" style={ smallButton } disabled={ null !== busy } onClick={ resend( row.actionId ) }>
                { busy === row.actionId ? 'Sending…' : 'Resend' }
              </button> }
          </li>
        ) ) }
      </ul>
    </div>
  )
}
