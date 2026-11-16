import React, { useEffect, useState } from 'react'

import { AddonEntryFolder, addonEntryFolders, addonFolderCount } from '../../../../../components/AddonSlots'
import Section from '../Section'
import Preloader from '../../../../../components/preloaders/Pulse2'
import usePopup from '../../../../../hooks/Popup'
import { deleteAllSpam, fetchSpam, fetchSpamCount, notSpam } from '../../../../../services/api'
import {
  SPAM_RETENTION_NOTE,
  confirmDeleteSpam,
  countGrouped,
  mergeGrouped,
  updateEntry,
  withoutEntry,
} from './spam'

export const INBOX = 'inbox'
export const SPAM = 'spam'

const PER_REQUEST = 10

/* `?folder=spam` in the location hash opens the spam folder (the captcha
   problem alert links there); `?folder=<id>` opens the add-on folder with
   that id when it is one of `addonIds`. Anything else opens the inbox. */
export function folderFromHash ( hash = window.location.hash, addonIds = [] ) {
  const query = String( hash || '' ).split( '?' )[ 1 ] || ''
  const wanted = new URLSearchParams( query ).get( 'folder' )
  return SPAM === wanted || addonIds.includes( wanted ) ? wanted : INBOX
}

const tabStyle = active => ( {
  background: active ? '#1e293b' : 'transparent',
  color: active ? '#fff' : '#334155',
  border: '1px solid ' + ( active ? '#1e293b' : '#cbd5e1' ),
  borderRadius: 6,
  padding: '6px 14px',
  fontSize: 14,
  cursor: 'pointer',
} )

export const smallButton = {
  background: '#fff',
  color: '#334155',
  border: '1px solid #cbd5e1',
  borderRadius: 6,
  padding: '4px 12px',
  fontSize: 13,
  cursor: 'pointer',
}

const noticeStyle = {
  background: '#f1f5f9',
  border: '1px solid #e2e8f0',
  borderRadius: 6,
  padding: '8px 12px',
  margin: '8px 0',
  fontSize: 14,
  color: '#334155',
}

const emptyPage = { preloader: true, submissions: {}, start: 0, more: false }

/**
 * A responses list with an Inbox / Spam (N) switch: one form's (`form`), or
 * every form's (no `form`).
 *
 * @param form        Form uid, or null for every form.
 * @param fetchInbox  ( start, limit ) => Promise of a day-grouped inbox page.
 * @param emptyInbox  What to show when the inbox is empty.
 */
export default function SubmissionsFolder ( { form = null, fetchInbox, emptyInbox } ) {
  const { openPopup } = usePopup()

  const [ folder, setFolder ] = useState( INBOX )
  const [ pages, setPages ] = useState( { [ INBOX ]: emptyPage, [ SPAM ]: emptyPage } )
  const [ spamCount, setSpamCount ] = useState( 0 )
  const [ notice, setNotice ] = useState( '' )
  const [ addonCounts, setAddonCounts ] = useState( {} )

  /* Add-ons' folders belong to one form's entries; the all-forms list has none. */
  const addonFolders = form ? addonEntryFolders() : []
  const addonFolder = addonFolders.find( f => f.id === folder )

  const fetchPage = ( which, start, limit ) => SPAM === which
    ? fetchSpam( form, start, limit )
    : fetchInbox( start, limit )

  const refreshCount = () => fetchSpamCount( form )
    .then( body => setSpamCount( Number( body?.count ) || 0 ) )
    .catch( () => {} )

  /* Re-reads one add-on folder's count; while it can't be known the label
     stands alone. */
  const refreshAddonCount = f => addonFolderCount( f, form ).then( n => setAddonCounts( c => {
    const next = { ...c }
    if ( null === n ) delete next[ f.id ]
    else next[ f.id ] = n
    return next
  } ) )

  const refreshAddonCounts = () => {
    setAddonCounts( {} )
    addonFolders.forEach( refreshAddonCount )
  }

  const load = which => {
    setPages( p => ( { ...p, [ which ]: emptyPage } ) )
    return fetchPage( which, 0, PER_REQUEST )
      .then( submissions => setPages( p => ( {
        ...p,
        [ which ]: { preloader: false, submissions, start: PER_REQUEST, more: countGrouped( submissions ) === PER_REQUEST },
      } ) ) )
      .catch( () => setPages( p => ( { ...p, [ which ]: { ...emptyPage, preloader: false } } ) ) )
  }

  useEffect( () => {
    const initial = folderFromHash( window.location.hash, addonFolders.map( f => f.id ) )
    setFolder( initial )
    setNotice( '' )
    if ( ! addonFolders.some( f => f.id === initial ) ) load( initial )
    refreshCount()
    refreshAddonCounts()
  }, [ form ] )

  const switchTo = which => e => {
    e.preventDefault()
    if ( which === folder ) return
    setFolder( which )
    setNotice( '' )
    if ( ! addonFolders.some( f => f.id === which ) ) load( which )
  }

  const loadMore = () => {
    const page = pages[ folder ]
    fetchPage( folder, page.start, PER_REQUEST )
      .then( submissions => setPages( p => ( {
        ...p,
        [ folder ]: {
          preloader: false,
          submissions: mergeGrouped( p[ folder ].submissions, submissions ),
          start: p[ folder ].start + PER_REQUEST,
          more: countGrouped( submissions ) === PER_REQUEST,
        },
      } ) ) )
      .catch( () => {} )
  }

  const dropFromSpam = uid => {
    setPages( p => ( { ...p, [ SPAM ]: { ...p[ SPAM ], submissions: withoutEntry( p[ SPAM ].submissions, uid ) } } ) )
    setSpamCount( c => Math.max( 0, c - 1 ) )
  }

  const handleNotSpam = uid => e => {
    e.preventDefault()
    notSpam( uid )
      .then( body => {
        dropFromSpam( uid )
        setNotice( body?.message || ( body?.notified
          ? 'Moved to the inbox. Its notifications and integrations have run now.'
          : 'Moved to the inbox.' ) )
      } )
      .catch( error => setNotice( error?.message || 'The entry could not be moved to the inbox.' ) )
  }

  const handleDelete = uid => e => {
    e.preventDefault()
    confirmDeleteSpam(
      openPopup,
      uid,
      () => { dropFromSpam( uid ); setNotice( 'The spam entry was deleted.' ) },
      () => setPages( p => ( { ...p, [ SPAM ]: { ...p[ SPAM ], submissions: updateEntry( p[ SPAM ].submissions, uid, { spam: { ...( findEntry( p[ SPAM ].submissions, uid )?.spam || {} ), filesKept: true } } ) } } ) ),
    )
  }

  const handleDeleteAll = e => {
    e.preventDefault()
    openPopup( {
      type: 'confirm',
      title: 'Delete all spam',
      description: `Delete ${ 1 === spamCount ? 'the spam entry' : `all ${ spamCount } spam entries` } and their uploaded files for good? This can't be undone.`,
      confirmLabel: 'Yes, delete all',
      onConfirm: async () => {
        const { removed, kept } = await deleteAllSpam( form )
        setNotice(
          `Deleted ${ removed } spam ${ 1 === removed ? 'entry' : 'entries' }.`
          + ( kept ? ` ${ kept } ${ 1 === kept ? 'was' : 'were' } kept because ${ 1 === kept ? 'its' : 'their' } uploaded files couldn't be removed.` : '' )
        )
        load( SPAM )
        refreshCount()
      },
    } )
  }

  const spamActions = submission => (
    <>
      <button type="button" style={ smallButton } onClick={ handleNotSpam( submission.uid ) }>Not spam</button>
      <button type="button" style={ smallButton } onClick={ handleDelete( submission.uid ) }>Delete</button>
    </>
  )

  const page = pages[ folder ] || emptyPage
  const days = Object.keys( page.submissions )

  return (
    <section className="ac-container">
      <div className="submissions-folder__switch" role="tablist" aria-label="Folder" style={ { display: 'flex', gap: 8, alignItems: 'center', margin: '8px 0 12px', flexWrap: 'wrap' } }>
        <button type="button" role="tab" aria-selected={ INBOX === folder } style={ tabStyle( INBOX === folder ) } onClick={ switchTo( INBOX ) }>
          Inbox
        </button>
        <button type="button" role="tab" aria-selected={ SPAM === folder } style={ tabStyle( SPAM === folder ) } onClick={ switchTo( SPAM ) }>
          Spam ({ spamCount })
        </button>
        { addonFolders.map( f => (
          <button key={ f.id } type="button" role="tab" aria-selected={ f.id === folder } style={ tabStyle( f.id === folder ) } onClick={ switchTo( f.id ) }>
            { f.label }{ f.id in addonCounts ? ` (${ addonCounts[ f.id ] })` : '' }
          </button>
        ) ) }
        { SPAM === folder &&
          <>
            <span style={ { fontSize: 13, color: '#64748b', marginLeft: 8 } }>{ SPAM_RETENTION_NOTE }</span>
            <button type="button" style={ { ...smallButton, marginLeft: 'auto' } } onClick={ handleDeleteAll } disabled={ 0 === spamCount }>
              Delete all spam
            </button>
          </> }
      </div>

      { notice && <div role="status" style={ noticeStyle }>{ notice }</div> }

      { addonFolder
        ? <AddonEntryFolder folder={ addonFolder } formId={ form } refreshCount={ () => { refreshAddonCount( addonFolder ) } } />
        : <>
          <div className="tabs">
            {
              page.preloader
                ? <Preloader/>
                : 0 < days.length
                  ? days.map( ( date, index ) => (
                      <Section key={ `${ folder }${ index }` } index={ index } title={ date } actions={ SPAM === folder ? spamActions : undefined }>
                        { page.submissions[ date ] }
                      </Section>
                    ) )
                  : SPAM === folder
                    ? <div style={ { textAlign: 'center', padding: '3rem 1rem', color: '#64748b' } }>
                        <p style={ { fontSize: 16, margin: 0 } }>No spam. Suspected spam is kept here for you to check, never thrown away.</p>
                      </div>
                    : emptyInbox
            }
          </div>
          {
            ! page.preloader && 0 < days.length &&
            <div className="load-more">
              {
                page.more
                  ? <button onClick={ loadMore }>Load More</button>
                  : <span>The End</span>
              }
            </div>
          }
      </> }
    </section>
  )
}

function findEntry ( grouped, uid ) {
  for ( const list of Object.values( grouped || {} ) ) {
    const found = list.find( s => s.uid === uid )
    if ( found ) return found
  }
  return null
}
