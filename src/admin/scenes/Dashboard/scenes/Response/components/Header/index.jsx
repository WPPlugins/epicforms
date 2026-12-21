import React, { useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { __ } from '@wordpress/i18n'
import { userTime } from '../../../../../../services/time'
import { markSpam, notSpam } from '../../../../../../services/api'
import { confirmDeleteSpam, spamReasonLabel, uncheckedLabel } from '../../../components/SubmissionsFolder/spam'
import { AddonEntryActions } from '../../../../../../components/AddonSlots'
import { Button, TitleRow } from '../../../../../../components/Kit'
import usePopup from '../../../../../../hooks/Popup'
import useBackLocation from '@epicformbuilder/admin/hooks/BackLocation'

/* Mark as spam (an inbox entry with no payment) or Not spam (a spam entry):
   the button, for the title row, and what it says once done. */
function useSpamControl ({ uid, spam, canMarkSpam, onSpamChange }) {
  const [ busy, setBusy ] = useState( false )
  const [ notice, setNotice ] = useState( '' )

  const run = ( request, change, message ) => () => {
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

  const button = spam
    ? <Button disabled={ busy } onClick={ run(
        notSpam,
        { spam: null, canMarkSpam: true },
        body => body?.message || ( body?.notified
          ? 'Moved to the inbox. Its notifications and integrations have run now.'
          : 'Moved to the inbox.' )
      ) }>Not spam</Button>
    : canMarkSpam
      ? <Button disabled={ busy } onClick={ run(
          markSpam,
          { spam: { reason: 'manual', filesKept: false }, canMarkSpam: false, unchecked: null },
          () => 'Moved to spam. Anything already sent for this entry stays sent.'
        ) }>Mark as spam</Button>
      : null

  return { button, notice }
}

/**
 * The entry page's head, like the form page's: the way back, the form's name
 * with when the entry came, its actions, and notes about the entry (spam,
 * over the limit) under them.
 */
export default function Header ({ response, onSpamChange = () => {} }) {
  const { from } = useBackLocation()
  const navigate = useNavigate()
  const { openPopup } = usePopup()
  const spamControl = useSpamControl({ ...response, onSpamChange })

  const timezone = window.__EPICFORMBUILDER__?.__USER__?.settings?.timezone
  const when = userTime({ timestamp: response.createdUTC, timezone, format: 'dd MMM, yyyy HH:mm' })

  const remove = () => {
    if ( response.spam ) {
      // A spam entry is deleted for good, with its uploaded files.
      confirmDeleteSpam( openPopup, response.uid, () => navigate( from ) )
      return
    }
    openPopup({ type: 'delete-submission', uid: response.uid, onSuccess: () => navigate( from ) })
  }

  const notes = [
    response.spam && `In spam: ${ spamReasonLabel( response.spam.reason ) }${ response.spam.filesKept ? '. Its uploaded files couldn\'t be removed.' : '' }`,
    ! response.spam && response.unchecked && uncheckedLabel( response.unchecked ),
    response.overLimit && ( response.overLimitPaid ? 'Accepted over the limit (paid)' : 'Accepted over the limit' ),
  ].filter( Boolean )

  return (
    <>
      <Link className="ef-back" to={ from }>{ '← ' + __( 'Back', 'epicforms' ) }</Link>
      <TitleRow
        title={ response.form?.title ?? '' }
        sub={ <>
          { when }
          { response.submittedBy && <>
            { ' · Submitted by ' }
            { response.submittedBy.url
              ? <a className="ef-link" href={ response.submittedBy.url }>{ response.submittedBy.name }</a>
              : response.submittedBy.name }
          </> }
        </> }
      >
        <AddonEntryActions
          uid={ response.uid }
          form={ { title: response.form?.title ?? '' } }
          createdUTC={ response.createdUTC ?? null }
          spam={ response.spam ?? null }
        />
        <Button onClick={ () => window.print() }>Print</Button>
        { spamControl.button }
        <Button variant="danger" onClick={ remove }>Delete</Button>
      </TitleRow>
      { notes.map( note => <p key={ note } className="ef-entry__note">{ note }</p> ) }
      { spamControl.notice && <p role="status" className="ef-entry__notice">{ spamControl.notice }</p> }
    </>
  )
}
