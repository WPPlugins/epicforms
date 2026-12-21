import React, { useEffect, useState } from 'react'
import { useParams } from 'react-router'
import { __, _n, sprintf } from '@wordpress/i18n'

import usePopup from '@epicformbuilder/admin/hooks/Popup'
import { deleteExport, fetchExportCount, fetchExports } from '../../../../../../services/api'
import { Panel, PanelHead, PeriodSelect, periodRange, siteToday, DataTable, Button, Empty } from '../../../../../../components/Kit'
import { formatDayRange, formatMoment, siteDay } from '../../../../../../services/locale'
import Progress from './components/Progress'
import Download from './components/Download'
import './export.scss'

const PER_REQUEST = 10

/* A stored "Y-m-d H:i:s" UTC time as a Date. */
const utcTime = utc => new Date( String( utc ).replace( ' ', 'T' ) + 'Z' )

/* An export's days, "9 Nov – 8 Dec 2026": the site's days its stored UTC
   range (first and last moment) covers. */
const datesOf = ex => formatDayRange( siteDay( utcTime( ex.from ) ), siteDay( utcTime( ex.to ) ) )

export default function Export () {
  const { uid } = useParams()
  const { openPopup } = usePopup()

  const [ period, setPeriod ] = useState( () => ( { preset: '30', ...periodRange( '30', siteToday() ) } ) )
  const [ count, setCount ] = useState( null )
  const [ countFailed, setCountFailed ] = useState( false )
  const [ exports, setExports ] = useState( [] )
  const [ more, setMore ] = useState( false )
  const [ loaded, setLoaded ] = useState( false )
  const [ notice, setNotice ] = useState( '' )
  const [ invalid, setInvalid ] = useState( false )

  useEffect( () => {
    let live = true
    setCount( null )
    setCountFailed( false )
    fetchExportCount( uid, period.start, period.end )
      .then( body => live && setCount( Number( body?.count ) || 0 ) )
      .catch( () => live && setCountFailed( true ) )
    return () => { live = false }
  }, [ uid, period.start, period.end ] )

  useEffect( () => {
    fetchExports( uid, 0, PER_REQUEST )
      .then( list => {
        const rows = Array.isArray( list ) ? list : []
        setExports( rows )
        setMore( PER_REQUEST === rows.length )
        setLoaded( true )
      } )
      .catch( () => setLoaded( true ) )
  }, [ uid ] )

  /* After an export finishes: put the newest one at the top. */
  const addNewest = ( start, limit ) => fetchExports( uid, start, limit )
    .then( list => setExports( prev => [ ...( list || [] ), ...prev.filter( e => ! ( list || [] ).some( n => n.uid === e.uid ) ) ] ) )
    .catch( () => {} )

  const loadMore = () => fetchExports( uid, exports.length, PER_REQUEST )
    .then( list => {
      const rows = Array.isArray( list ) ? list : []
      setExports( prev => [ ...prev, ...rows.filter( r => ! prev.some( p => p.uid === r.uid ) ) ] )
      setMore( PER_REQUEST === rows.length )
    } )
    .catch( () => {} )

  const remove = ex => openPopup( {
    type: 'confirm',
    title: __( 'Delete this export', 'epicforms' ),
    description: sprintf( __( 'Delete %s for good? This can’t be undone.', 'epicforms' ), ex.filename ),
    confirmLabel: __( 'Yes, delete it', 'epicforms' ),
    onConfirm: async () => {
      try {
        await deleteExport( uid, ex.uid )
        setExports( prev => prev.filter( e => e.uid !== ex.uid ) )
        setNotice( '' )
      } catch ( error ) {
        // Already gone (deleted in another tab, say): it leaves the list too.
        if ( 404 === error?.data?.status ) {
          setExports( prev => prev.filter( e => e.uid !== ex.uid ) )
        }
        setNotice( error?.message || __( 'The export couldn’t be deleted.', 'epicforms' ) )
      }
    },
  } )

  const n = count ?? 0
  const columns = [
    { key: 'file', label: __( 'File', 'epicforms' ) },
    { key: 'dates', label: __( 'Dates', 'epicforms' ) },
    { key: 'items', label: __( 'Submissions', 'epicforms' ), numeric: true },
    { key: 'created', label: __( 'Created', 'epicforms' ) },
    { key: 'actions', label: __( 'Actions', 'epicforms' ) },
  ]
  const rows = exports.map( ex => ( {
    file: ex.filename,
    dates: datesOf( ex ),
    items: Number( ex.items ) || 0,
    created: ex.started ? formatMoment( utcTime( ex.started ), { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' } ) : '',
    actions: (
      <span className="ef-actions">
        <Download exportData={ ex } />
        <button type="button" className="ef-link ef-link--danger" onClick={ () => remove( ex ) }>{ __( 'Delete', 'epicforms' ) }</button>
      </span>
    ),
  } ) )

  return (
    <>
      <Panel>
        <PanelHead title={ __( 'Export submissions', 'epicforms' ) } />
        <div className="ef-export">
          <div className="ef-field">
            <span>{ __( 'Period', 'epicforms' ) }</span>
            <PeriodSelect id="ef-export-period" value={ period } onChange={ setPeriod } onInvalid={ setInvalid } />
          </div>
          <label className="ef-field">
            <span>{ __( 'Format', 'epicforms' ) }</span>
            <select className="ef-select ef-export__format" defaultValue="csv">
              <option value="csv">{ __( 'CSV (opens in Excel, Numbers, Google Sheets)', 'epicforms' ) }</option>
            </select>
          </label>
          <Progress
            uid={ uid }
            type="csv"
            from={ period.start }
            to={ period.end }
            className="ef-export__go"
            disabled={ invalid || ( ! countFailed && ( null === count || 0 === n ) ) }
            addExportedToList={ addNewest }
          >
            { countFailed
              ? __( 'Export submissions', 'epicforms' )
              : sprintf( _n( 'Export %d submission', 'Export %d submissions', n, 'epicforms' ), n ) }
          </Progress>
          { countFailed && (
            <p className="ef-error ef-export__count-error" role="alert">
              { __( 'The submissions couldn’t be counted. You can still export them.', 'epicforms' ) }
            </p>
          ) }
          <p className="ef-export__hint">
            { __( 'Spam isn’t included. The file appears in the list below when it’s ready.', 'epicforms' ) }
          </p>
        </div>
      </Panel>

      <Panel>
        <PanelHead title={ __( 'Your exports', 'epicforms' ) }>
          <span className="ef-muted">{ __( 'Files are kept until you delete them.', 'epicforms' ) }</span>
        </PanelHead>
        { notice && <p className="ef-error ef-export__notice" role="alert">{ notice }</p> }
        { 0 < exports.length
          ? <DataTable columns={ columns } rows={ rows } />
          : loaded && <Empty>{ __( 'No exports yet. Pick the days above and export them.', 'epicforms' ) }</Empty> }
        { more && (
          <div className="ef-entries__more">
            <Button onClick={ loadMore }>{ __( 'Load more', 'epicforms' ) }</Button>
          </div>
        ) }
      </Panel>
    </>
  )
}
