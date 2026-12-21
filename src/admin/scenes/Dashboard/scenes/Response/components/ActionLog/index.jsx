import React, { useState } from 'react'
import { userTime } from '../../../../../../services/time'
import { resendAction } from '../../../../../../services/api'
import { Button, Panel, PanelHead } from '../../../../../../components/Kit'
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

  const resend = actionId => () => {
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
    <Panel className="response__actions">
      <PanelHead title={ heading( log.rows ) }/>
      <div className="ef-entry__actions">
        { log.blocked &&
          <p className="response__actions-blocked ef-entry__muted">{ log.blocked }</p> }
        <ul className="ef-entry__action-list">
          { log.rows.map( row => (
            <li key={ row.actionId } className="response__action" data-status={ row.status }>
              <div className="ef-entry__action-text">
                <div>
                  <strong>{ row.name }</strong>
                  { row.detail ? <span className="ef-entry__muted"> { row.detail }</span> : null }
                  { ! row.removed && ! row.active ? <span className="ef-entry__muted"> (switched off in the form)</span> : null }
                </div>
                <div>
                  <span className="response__action-status" style={{ color: statusColor( row.status ) }}>{ statusLabel( row ) }</span>
                  <span className="ef-entry__muted"> · { when( row.utc ) }</span>
                  { row.attempts > 1 ? <span className="ef-entry__muted"> · { row.attempts } attempts</span> : null }
                </div>
                { row.reason &&
                  <div className="response__action-reason">{ row.reason }</div> }
                { notices[ row.actionId ] &&
                  <div role="status">{ notices[ row.actionId ] }</div> }
              </div>
              { row.canResend &&
                <Button size="sm" disabled={ null !== busy } onClick={ resend( row.actionId ) }>
                  { busy === row.actionId ? 'Sending…' : 'Resend' }
                </Button> }
            </li>
          ) ) }
        </ul>
      </div>
    </Panel>
  )
}
