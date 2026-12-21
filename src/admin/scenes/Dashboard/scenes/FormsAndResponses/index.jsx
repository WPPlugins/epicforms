import React, { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router'
import { __, _n, sprintf } from '@wordpress/i18n'

import { FormsListContextProvider } from '../../../../contexts/FormsList'
import useFormsList from '../../../../hooks/FormsList'
import usePopup from '../../../../hooks/Popup'
import { formatMoment, formatNumber, siteDay } from '../../../../services/locale'
import { TitleRow, Panel, DataTable, TextActions, Button, Empty } from '../../../../components/Kit'
import CreateForm from '../../components/CreateForm'
import './forms.scss'

const SEARCH_FROM = 10
const SEARCH_DELAY = 300

const siteDate = timestamp => formatMoment( new Date( timestamp * 1000 ), { day: 'numeric', month: 'short', year: 'numeric' } )

/* The calendar day before a "Y-m-d" day. */
const dayBefore = day => new Date( Date.parse( day + 'T00:00:00Z' ) - 86400000 ).toISOString().slice( 0, 10 )

/* "2:05 PM today", "Yesterday" or "20 Nov", in the site's time zone and the
   admin's language; "—" without an entry. */
export function lastEntry ( timestamp, now = new Date() ) {
  if ( ! timestamp ) {
    return '—'
  }

  const at = new Date( timestamp * 1000 )
  const day = siteDay( at )
  const today = siteDay( now )

  if ( day === today ) {
    /* translators: %s: time of day */
    return sprintf( __( '%s today', 'epicforms' ), formatMoment( at, { hour: 'numeric', minute: '2-digit' } ) )
  }
  if ( day === dayBefore( today ) ) {
    return __( 'Yesterday', 'epicforms' )
  }

  return formatMoment( at, day.slice( 0, 4 ) === today.slice( 0, 4 )
    ? { day: 'numeric', month: 'short' }
    : { day: 'numeric', month: 'short', year: 'numeric' } )
}

function FormCell ( { form } ) {
  const published = !! form.publishedUTC
  const state = ! published
    ? [ 'draft', __( 'Draft', 'epicforms' ) ]
    : form.unpublishedChanges
      ? [ 'changes', __( 'Unpublished changes', 'epicforms' ) ]
      : [ 'published', __( 'Published', 'epicforms' ) ]

  const line = ! published
    ? __( 'Not published yet', 'epicforms' )
    : sprintf( __( 'Published %s', 'epicforms' ), siteDate( form.publishedUTC ) )
      + ( form.unpublishedChanges ? ' · ' + __( 'changes not published yet', 'epicforms' ) : '' )

  return (
    <>
      <Link className="ef-form-name" to={ `/form/${ form.uid }/responses?from=/forms-and-responses` }>
        { form.title || __( 'Untitled form', 'epicforms' ) }
      </Link>
      <span className={ `ef-state ef-state--${ state[ 0 ] }` }>{ state[ 1 ] }</span>
      <div className="ef-form-sub">{ line }</div>
    </>
  )
}

function FormActions ( { form } ) {
  const { openPopup } = usePopup()
  const { addForm, removeForm } = useFormsList()
  const [ copied, setCopied ] = useState( false )
  const timer = useRef( null )

  useEffect( () => () => clearTimeout( timer.current ), [] )

  const published = !! form.publishedUTC

  const copyLink = () => {
    if ( ! navigator.clipboard ) {
      return
    }
    navigator.clipboard.writeText( form.pageLink ).then( () => {
      setCopied( true )
      clearTimeout( timer.current )
      timer.current = setTimeout( () => setCopied( false ), 2000 )
    } ).catch( () => {} )
  }

  return (
    <TextActions actions={ [
      { label: __( 'Submissions', 'epicforms' ), to: `/form/${ form.uid }/responses?from=/forms-and-responses` },
      { label: __( 'Edit', 'epicforms' ), to: `/editor/${ form.uid }/fields` },
      published
        ? { label: __( 'Embed', 'epicforms' ), onClick: () => openPopup( { type: 'embed-form', uid: form.uid, published } ) }
        : { label: __( 'Embed after publishing', 'epicforms' ), muted: true },
      { label: copied ? __( 'Copied', 'epicforms' ) : __( 'Copy link', 'epicforms' ), hidden: ! form.pageLink, onClick: copyLink },
      { label: __( 'Duplicate', 'epicforms' ), onClick: () => openPopup( { type: 'copy-form', uid: form.uid, title: form.title, description: form.description, onSuccess: addForm } ) },
      { label: __( 'Delete', 'epicforms' ), danger: true, onClick: () => openPopup( { type: 'delete-form', uid: form.uid, onSuccess: removeForm } ) },
    ] } />
  )
}

function FormsTable () {
  const { forms, more, moreFailed, loadMore, loading, search, setSearch } = useFormsList()
  const [ term, setTerm ] = useState( '' )
  const [ searchable, setSearchable ] = useState( false )
  const timer = useRef( null )

  useEffect( () => () => clearTimeout( timer.current ), [] )

  useEffect( () => {
    if ( ! search && ( SEARCH_FROM < forms.length || ( SEARCH_FROM <= forms.length && more ) ) ) {
      setSearchable( true )
    }
  }, [ forms.length, more, search ] )

  const onSearch = e => {
    const value = e.target.value
    setTerm( value )
    clearTimeout( timer.current )
    timer.current = setTimeout( () => setSearch( value.trim() ), SEARCH_DELAY )
  }

  const sub = more
    /* translators: %s: number of forms loaded so far */
    ? sprintf( _n( 'More than %s form', 'More than %s forms', forms.length, 'epicforms' ), formatNumber( forms.length ) )
    /* translators: %s: number of forms */
    : sprintf( _n( '%s form', '%s forms', forms.length, 'epicforms' ), formatNumber( forms.length ) )

  const columns = [
    { key: 'form', label: __( 'Form', 'epicforms' ) },
    { key: 'day', label: __( 'Today', 'epicforms' ), numeric: true },
    { key: 'week', label: __( 'Last 7 days', 'epicforms' ), numeric: true },
    { key: 'month', label: __( 'Last 30 days', 'epicforms' ), numeric: true },
    { key: 'last', label: __( 'Last entry', 'epicforms' ) },
    { key: 'actions', label: __( 'Actions', 'epicforms' ) },
  ]

  const rows = forms.map( form => ( {
    form: <FormCell form={ form } />,
    day: Number( form.statistics?.day ) || 0,
    week: Number( form.statistics?.week ) || 0,
    month: Number( form.statistics?.month ) || 0,
    last: <span className="ef-last">{ lastEntry( form.lastEntryUTC ) }</span>,
    actions: <FormActions form={ form } />,
  } ) )

  return (
    <div className="epicforms-kit admin-page ef-forms">
      <TitleRow title={ __( 'Forms', 'epicforms' ) } sub={ loading && ! forms.length ? null : sub }>
        { searchable && (
          <input
            type="search"
            className="ef-input ef-search"
            placeholder={ __( 'Search forms', 'epicforms' ) }
            aria-label={ __( 'Search forms', 'epicforms' ) }
            value={ term }
            onChange={ onSearch }
          />
        ) }
      </TitleRow>
      <Panel>
        { 0 < forms.length
          ? <DataTable columns={ columns } rows={ rows } />
          : ! loading && (
            search
              ? <Empty>{ sprintf( __( 'No forms match “%s”.', 'epicforms' ), search ) }</Empty>
              : <div className="ef-forms__first">
                  <CreateForm label={ __( 'Create your first form', 'epicforms' ) } className="btn btn__create-first-form"/>
                </div>
          ) }
        { more && ! loading && (
          <div className="ef-entries__more">
            <Button onClick={ () => loadMore() }>{ __( 'Load more', 'epicforms' ) }</Button>
            { moreFailed && <p className="ef-error" role="alert">{ __( 'Couldn’t load more forms. Try again.', 'epicforms' ) }</p> }
          </div>
        ) }
      </Panel>
    </div>
  )
}

export default function FormsAndResponses () {
  return (
    <FormsListContextProvider>
      <FormsTable />
    </FormsListContextProvider>
  )
}
