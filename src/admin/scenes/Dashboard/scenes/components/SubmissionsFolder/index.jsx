import React, { useEffect, useState } from 'react'
import { __, _n, sprintf } from '@wordpress/i18n'

import { AddonEntryFolder, addonEntryFolders, addonFolderCount } from '../../../../../components/AddonSlots'
import { Tabs, Button, Empty } from '../../../../../components/Kit'
import Section from '../Section'
import Preloader from '../../../../../components/preloaders/Pulse2'
import usePopup from '../../../../../hooks/Popup'
import { deleteAllSpam, fetchSpam, fetchSpamCount, notSpam } from '../../../../../services/api'
import {
  confirmDeleteSpam,
  countGrouped,
  mergeGrouped,
  spamRetentionNote,
  updateEntry,
  withoutEntry,
} from './spam'
import { formatNumber } from '../../../../../services/locale'
import './list.scss'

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

const emptyPage = { preloader: true, submissions: {}, start: 0, more: false }

/**
 * A responses list under Inbox, add-on folders and Spam tabs: one form's
 * (`form`), or every form's (no `form`).
 *
 * @param form         Form uid, or null for every form.
 * @param fetchInbox   ( start, limit ) => Promise of a day-grouped inbox page.
 * @param emptyInbox   What to show when the inbox is empty.
 * @param showFormName Whether rows name their form (the all-forms list does).
 * @param unread       The Inbox tab's count, or null for none.
 * @param open         `{ folder, at }`: switches to that folder whenever it changes (a link elsewhere on the page).
 */
export default function SubmissionsFolder ( { form = null, fetchInbox, emptyInbox, showFormName = null === form, unread = null, open = null } ) {
  const { openPopup } = usePopup()

  const [ folder, setFolder ] = useState( INBOX )
  const [ pages, setPages ] = useState( { [ INBOX ]: emptyPage, [ SPAM ]: emptyPage } )
  const [ spamCount, setSpamCount ] = useState( 0 )
  const [ notice, setNotice ] = useState( '' )
  const [ addonCounts, setAddonCounts ] = useState( {} )

  /* One form's list has every add-on folder; the all-forms list only those
     that declare `allForms`. */
  const addonFolders = addonEntryFolders( form ? 'form' : 'all' )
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

  const switchTo = which => {
    if ( which === folder ) return
    setFolder( which )
    setNotice( '' )
    if ( ! addonFolders.some( f => f.id === which ) ) load( which )
  }

  useEffect( () => {
    if ( open && ( SPAM === open.folder || INBOX === open.folder || addonFolders.some( f => f.id === open.folder ) ) ) {
      switchTo( open.folder )
    }
  }, [ open ] )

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
          ? __( 'Moved to the inbox. Its notifications and integrations have run now.', 'epicforms' )
          : __( 'Moved to the inbox.', 'epicforms' ) ) )
      } )
      .catch( error => setNotice( error?.message || __( 'The entry could not be moved to the inbox.', 'epicforms' ) ) )
  }

  const handleDelete = uid => e => {
    e.preventDefault()
    confirmDeleteSpam(
      openPopup,
      uid,
      () => { dropFromSpam( uid ); setNotice( __( 'The spam entry was deleted.', 'epicforms' ) ) },
      () => setPages( p => ( { ...p, [ SPAM ]: { ...p[ SPAM ], submissions: updateEntry( p[ SPAM ].submissions, uid, { spam: { ...( findEntry( p[ SPAM ].submissions, uid )?.spam || {} ), filesKept: true } } ) } } ) ),
    )
  }

  const handleDeleteAll = e => {
    e.preventDefault()
    openPopup( {
      type: 'confirm',
      title: __( 'Delete all spam', 'epicforms' ),
      description: 1 === spamCount
        ? __( 'Delete the spam entry and its uploaded files for good? This can\'t be undone.', 'epicforms' )
        : sprintf(
          // Both forms carry the number: in some languages the first form also covers 21, 31 and so on.
          /* translators: %s: number of spam entries */
          _n( 'Delete %s spam entry and its uploaded files for good? This can\'t be undone.', 'Delete all %s spam entries and their uploaded files for good? This can\'t be undone.', spamCount, 'epicforms' ),
          formatNumber( spamCount )
        ),
      confirmLabel: __( 'Yes, delete all', 'epicforms' ),
      onConfirm: async () => {
        const { removed, kept } = await deleteAllSpam( form )
        setNotice(
          /* translators: %s: number of spam entries deleted */
          sprintf( _n( 'Deleted %s spam entry.', 'Deleted %s spam entries.', removed, 'epicforms' ), formatNumber( removed ) )
          + ( kept
            /* translators: %s: number of spam entries kept */
            ? ' ' + sprintf( _n( '%s was kept because its uploaded files couldn\'t be removed.', '%s were kept because their uploaded files couldn\'t be removed.', kept, 'epicforms' ), formatNumber( kept ) )
            : '' )
        )
        load( SPAM )
        refreshCount()
      },
    } )
  }

  const spamActions = submission => (
    <>
      <Button size="sm" onClick={ handleNotSpam( submission.uid ) }>{ __( 'Not spam', 'epicforms' ) }</Button>
      <Button size="sm" variant="danger" onClick={ handleDelete( submission.uid ) }>{ __( 'Delete', 'epicforms' ) }</Button>
    </>
  )

  const page = pages[ folder ] || emptyPage
  const days = Object.keys( page.submissions )

  const tabs = [
    { id: INBOX, label: __( 'Inbox', 'epicforms' ), count: unread, tone: 'grey' },
    ...addonFolders.map( f => ( { id: f.id, label: f.label, count: addonCounts[ f.id ] ?? null, tone: 'grey' } ) ),
    { id: SPAM, label: __( 'Spam', 'epicforms' ), count: spamCount, tone: 'red' },
  ]

  const spamExtra = SPAM === folder
    ? <>
        <span>{ spamRetentionNote() }</span>
        <Button size="sm" variant="danger" onClick={ handleDeleteAll } disabled={ 0 === spamCount }>
          { __( 'Delete all spam', 'epicforms' ) }
        </Button>
      </>
    : null

  return (
    <section className="ef-panel ef-entries">
      <Tabs tabs={ tabs } active={ folder } onChange={ switchTo } extra={ spamExtra } />

      { notice && <div role="status" className="ef-notice">{ notice }</div> }

      { addonFolder
        ? <AddonEntryFolder folder={ addonFolder } formId={ form } refreshCount={ () => { refreshAddonCount( addonFolder ) } } />
        : <>
          <div className="ef-entries__list">
            {
              page.preloader
                ? <Preloader/>
                : 0 < days.length
                  ? days.map( date => (
                      <Section key={ `${ folder }-${ date }` } title={ date } showFormName={ showFormName } actions={ SPAM === folder ? spamActions : undefined }>
                        { page.submissions[ date ] }
                      </Section>
                    ) )
                  : SPAM === folder
                    ? <Empty>{ __( 'No spam. Suspected spam is kept here for you to check, never thrown away.', 'epicforms' ) }</Empty>
                    : emptyInbox
            }
          </div>
          {
            ! page.preloader && 0 < days.length && page.more &&
            <div className="ef-entries__more">
              <Button onClick={ loadMore }>{ __( 'Load more', 'epicforms' ) }</Button>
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
