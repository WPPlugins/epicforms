import React, { useEffect, useState } from 'react'
import { Link } from 'react-router'
import { __, _n, sprintf } from '@wordpress/i18n'

import {
  fetchForms,
  fetchRecentSubmissions,
  fetchSubmissionsSummary,
} from '../../../../services/api'
import SubmissionsFolder from '../components/SubmissionsFolder'
import ExampleSubmission from '../components/ExampleSubmission'
import WelcomePage from '../../../../components/WelcomePage'
import { TitleRow } from '../../../../components/Kit'
import { formatNumber } from '../../../../services/locale'

const NO_SUMMARY = { unread: 0, today: 0, spam: 0 }

/* The status line: "2 unread · 3 today · 4 in spam", each part left out at 0;
   null when every part is. */
function statusLine ( summary, onSpam ) {
  const parts = []

  if ( 0 < summary.unread ) {
    /* translators: %s: number of unread entries */
    parts.push( <b key="unread">{ sprintf( _n( '%s unread', '%s unread', summary.unread, 'epicforms' ), formatNumber( summary.unread ) ) }</b> )
  }
  if ( 0 < summary.today ) {
    /* translators: %s: number of entries that came in today */
    parts.push( <span key="today">{ sprintf( _n( '%s today', '%s today', summary.today, 'epicforms' ), formatNumber( summary.today ) ) }</span> )
  }
  if ( 0 < summary.spam ) {
    /* translators: %s: number of entries in the spam folder */
    parts.push( <Link key="spam" className="ef-link" to="/?folder=spam" onClick={ onSpam }>{ sprintf( _n( '%s in spam', '%s in spam', summary.spam, 'epicforms' ), formatNumber( summary.spam ) ) }</Link> )
  }

  return parts.length
    ? parts.map( ( part, i ) => <React.Fragment key={ i }>{ 0 < i && ' · ' }{ part }</React.Fragment> )
    : null
}

export default function Index () {

  const [ forms, setForms ] = useState( [] )
  const [ formsLoading, setFormsLoading ] = useState( true )
  const [ summary, setSummary ] = useState( null )
  const [ fresh, setFresh ] = useState( false )
  const [ open, setOpen ] = useState( null )

  useEffect( () => {
    setFormsLoading( true )
    fetchForms( 0, 1 ).then( list => {
      setForms( list )
      setFormsLoading( false )
    } ).catch( () => setFormsLoading( false ) )

    fetchSubmissionsSummary()
      .then( body => {
        const next = {
          unread: Number( body?.unread ) || 0,
          today: Number( body?.today ) || 0,
          spam: Number( body?.spam ) || 0,
        }
        setSummary( next )

        // Nothing new: is there anything at all? Only then is it a fresh install.
        if ( 0 === next.unread + next.today + next.spam ) {
          fetchRecentSubmissions( 0, 1 )
            .then( page => setFresh( 0 === Object.keys( page || {} ).length ) )
            .catch( () => {} )
        }
      } )
      .catch( () => setSummary( NO_SUMMARY ) )
  }, [] )

  if ( formsLoading ) {
    return null
  }
  if ( ! Array.isArray( forms ) || 0 === forms.length ) {
    return <WelcomePage />
  }

  const counts = summary || NO_SUMMARY
  const sub = fresh
    ? __( 'New entries from all your forms will show up here.', 'epicforms' )
    : statusLine( counts, () => setOpen( { folder: 'spam', at: Date.now() } ) )

  return (
    <div className="epicforms-kit admin-page">
      <TitleRow title={ __( 'Welcome!', 'epicforms' ) } sub={ sub } />
      <SubmissionsFolder
        fetchInbox={ fetchRecentSubmissions }
        emptyInbox={ <ExampleSubmission/> }
        unread={ counts.unread }
        open={ open }
      />
    </div>
  )
}
