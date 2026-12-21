import React, { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router'
import { __, _n, sprintf } from '@wordpress/i18n'
import {
  fetchLogDays,
  fetchLogProblems,
  fetchSettings,
  markLogSorted,
  updateSettings,
} from '../../../../services/api'
import { downloadFile } from '../../../../services/download'
import { formatDay, formatMoment } from '../../../../services/locale'
import { TitleRow, Panel, PanelHead, Button, Switch } from '../../../../components/Kit'
import './logs.scss'

// Date and time of a unix timestamp, on the site's clock, in the admin's language.
function formatDateTime ( seconds ) {
  return formatMoment( new Date( seconds * 1000 ), { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' } )
}

function formatSize ( bytes ) {
  if ( bytes >= 1024 * 1024 ) return ( bytes / ( 1024 * 1024 ) ).toFixed( 1 ) + ' MB'
  return Math.max( 1, Math.round( bytes / 1024 ) ) + ' KB'
}

// "Tue 8 Dec · 2 KB" for a log day like 2026-12-08, in the admin's language;
// a file from before the names carried a random part (2026-12-08.log) says
// it is the older one.
function dayLabel ( { day, name, size } ) {
  const text = formatDay( day, { weekday: 'short', day: 'numeric', month: 'short' } )
  const older = /^\d{4}-\d{2}-\d{2}\.log$/.test( name || '' ) ? ' ' + __( '(older file)', 'epicforms' ) : ''
  return text + older + ' · ' + formatSize( size )
}

const tryAgain = () => __( 'That didn’t work. Please try again.', 'epicforms' )

// The server escapes placeholder values; turn entities back into plain text.
// DOMParser documents never run scripts, and the result is only used as text.
function decodeEntities ( text ) {
  if ( typeof text !== 'string' || ! text.includes( '&' ) ) return text || ''
  return new DOMParser().parseFromString( text, 'text/html' ).documentElement.textContent ?? ''
}

function ProblemCard ( { problem, onSorted, newestDay } ) {
  const [ busy, setBusy ] = useState( false )
  const [ failed, setFailed ] = useState( false )

  const sorted = async () => {
    setBusy( true )
    setFailed( false )
    try {
      await markLogSorted( problem.key, problem.last )
      onSorted( problem )
    } catch ( e ) {
      setBusy( false )
      setFailed( true )
    }
  }

  return (
    <article className="logs-page__card">
      <div className="logs-page__card-top">
        <h3 className="logs-page__card-title">{ decodeEntities( problem.title ) }</h3>
        { problem.count > 1 && (
          <span className="logs-page__tag logs-page__tag_red">
            { sprintf( __( '%d times', 'epicforms' ), problem.count ) }
          </span>
        ) }
        { problem.unrecognised && (
          <span className="logs-page__tag logs-page__tag_grey">{ __( 'Not recognised', 'epicforms' ) }</span>
        ) }
        <span className="logs-page__date">{ formatDateTime( problem.last ) }</span>
      </div>

      <p className="logs-page__why">{ decodeEntities( problem.why ) }</p>

      <div className="logs-page__todo">
        <div className="logs-page__todo-text">
          <strong>{ __( 'What to do:', 'epicforms' ) }</strong> { decodeEntities( problem.fix ) }
        </div>
        <div className="logs-page__todo-buttons">
          { problem.unrecognised ? (
            <Button
              variant="primary"
              disabled={ ! newestDay }
              onClick={ () => newestDay && downloadFile( newestDay.download, newestDay.name ) }
            >{ __( 'Download logs for support', 'epicforms' ) }</Button>
          ) : problem.action && (
            <Link className="ef-btn ef-btn--primary" to={ problem.action.route }>
              { decodeEntities( problem.action.label ) }
            </Link>
          ) }
          <Button disabled={ busy } onClick={ sorted }>
            { __( 'Hide, it’s sorted', 'epicforms' ) }
          </Button>
        </div>
      </div>
      { failed && <p className="logs-page__error" role="alert">{ tryAgain() }</p> }

      <details className="logs-page__details">
        <summary>{ __( 'Technical details for support', 'epicforms' ) }</summary>
        <pre>{ ( problem.raw || [] ).join( '\n' ) }</pre>
      </details>
    </article>
  )
}

export default function Logs () {
  const [ data, setData ] = useState( null )
  const [ failed, setFailed ] = useState( false )
  const [ days, setDays ] = useState( [] )
  const [ daysFailed, setDaysFailed ] = useState( false )
  // Null until the settings answer; the report's debugUntil stands in meanwhile, or if they fail.
  const [ debugUntil, setDebugUntil ] = useState( null )
  const [ settingsFailed, setSettingsFailed ] = useState( false )
  const [ debugFailed, setDebugFailed ] = useState( false )
  const [ showQuiet, setShowQuiet ] = useState( false )
  const [ fileName, setFileName ] = useState( '' )
  const [ savingDebug, setSavingDebug ] = useState( false )

  useEffect( () => {
    let live = true
    fetchLogProblems().then( d => live && setData( d ) ).catch( () => live && setFailed( true ) )
    fetchLogDays().then( d => {
      if ( ! live ) return
      const list = Array.isArray( d ) ? d : []
      setDays( list )
      setFileName( list[ 0 ]?.name || '' )
    } ).catch( () => live && setDaysFailed( true ) )
    fetchSettings().then( s => live && setDebugUntil( Number( s?.debug_logging_until ) || 0 ) ).catch( () => live && setSettingsFailed( true ) )
    return () => { live = false }
  }, [] )

  const handleSorted = useCallback( problem => {
    setData( prev => ( { ...prev, problems: prev.problems.filter( p => p.key !== problem.key ) } ) )
  }, [] )

  const until = debugUntil ?? ( Number( data?.debugUntil ) || 0 )
  const debugOn = until * 1000 > Date.now()
  // Whether debug logging is on is known from the settings or, failing them, the report.
  const debugKnown = null !== debugUntil || !! data
  const debugPending = ! debugKnown && ! ( settingsFailed && failed )

  const toggleDebug = async enabled => {
    setSavingDebug( true )
    setDebugFailed( false )
    try {
      await updateSettings( { debug_logging: enabled } )
      const s = await fetchSettings()
      setDebugUntil( Number( s?.debug_logging_until ) || 0 )
    } catch ( err ) {
      setDebugFailed( true )
    } finally {
      setSavingDebug( false )
    }
  }

  const problems = data?.problems || []
  const quiet = data?.quiet || []
  const chosen = days.find( d => d.name === fileName )

  return (
    <div className="epicforms-kit admin-page logs-page">
      <TitleRow
        title={ __( 'Is everything working?', 'epicforms' ) }
        sub={ __( 'Problems Epic Forms ran into with payments, emails, add-ons and spam checks', 'epicforms' ) }
      />

      { ! failed && ! data && (
        <div className="logs-page__summary logs-page__summary_neutral" role="status">
          <strong>{ __( 'Checking for problems…', 'epicforms' ) }</strong>
        </div>
      ) }

      { failed && (
        <div className="logs-page__summary logs-page__summary_neutral">
          <strong>{ __( 'Couldn’t check for problems right now', 'epicforms' ) }</strong>
          <span>{ __( 'Reload the page to try again. If it keeps happening, download a day’s log below and send it to support.', 'epicforms' ) }</span>
        </div>
      ) }

      { ! failed && data && (
        problems.length > 0 ? (
          <div className="logs-page__summary logs-page__summary_bad">
            <strong>
              { sprintf(
                _n( '%d thing needs a look', '%d things need a look', problems.length, 'epicforms' ),
                problems.length
              ) }
            </strong>
            <span>{ __( 'From the last 7 days, newest first. Each one says what to do.', 'epicforms' ) }</span>
          </div>
        ) : (
          <div className="logs-page__summary logs-page__summary_good">
            <strong>{ __( 'Everything is working', 'epicforms' ) }</strong>
            <span>{ __( 'No problems with payments, emails, add-ons or spam checks in the last 7 days.', 'epicforms' ) }</span>
          </div>
        )
      ) }

      { ! failed && problems.map( problem => (
        <ProblemCard key={ problem.key } problem={ problem } onSorted={ handleSorted } newestDay={ days[ 0 ] } />
      ) ) }

      { ! failed && quiet.length > 0 && (
        <div className="logs-page__quiet">
          <div className="logs-page__quiet-line">
            <span>{ sprintf( _n( '%d other thing was recorded that needs nothing from you.', '%d other things were recorded that need nothing from you.', quiet.length, 'epicforms' ), quiet.length ) }</span>
            <button type="button" className="ef-link" onClick={ () => setShowQuiet( v => ! v ) }>
              { showQuiet ? __( 'Hide them', 'epicforms' ) : __( 'Show them', 'epicforms' ) }
            </button>
          </div>
          { showQuiet && (
            <ul>
              { quiet.map( ( q, i ) => (
                <li key={ i }>{ decodeEntities( q.title ) } <span className="logs-page__count">× { q.count }</span></li>
              ) ) }
            </ul>
          ) }
        </div>
      ) }

      <Panel className="logs-page__panel">
        <PanelHead title={ __( 'Logs for support', 'epicforms' ) } />
        <div className="logs-page__panel-body">
        <div className="logs-page__switch">
          <Switch
            checked={ debugOn }
            disabled={ savingDebug || debugPending }
            onChange={ toggleDebug }
            label={ debugOn
              ? sprintf( __( 'Debug logging is on until %s', 'epicforms' ), formatDateTime( until ) )
              : __( 'Debug logging is off', 'epicforms' ) }
          />
        </div>
        <p className="logs-page__hint">
          { debugOn
            ? __( 'Epic Forms is recording every request to other services and each step of its integrations. It turns itself off after 7 days, or turn it off when you have what you need.', 'epicforms' )
            : __( 'Errors are always recorded. Turn this on to pinpoint a problem: Epic Forms will also record every request to other services and each step of its integrations, for 7 days.', 'epicforms' ) }
        </p>
        { debugFailed && <p className="logs-page__error" role="alert">{ tryAgain() }</p> }
        { ! debugKnown && settingsFailed && failed && (
          <p className="logs-page__error" role="alert">{ __( 'Couldn’t tell whether debug logging is on. Reload the page to try again.', 'epicforms' ) }</p>
        ) }

        <div className="logs-page__download">
          <label htmlFor="logs-day">{ __( 'Download one day’s log:', 'epicforms' ) }</label>
          <select id="logs-day" className="ef-select" value={ fileName } onChange={ e => setFileName( e.target.value ) }>
            { days.map( d => <option key={ d.name } value={ d.name }>{ dayLabel( d ) }</option> ) }
          </select>
          <Button
            disabled={ ! chosen }
            onClick={ () => chosen && downloadFile( chosen.download, chosen.name ) }
          >{ __( 'Download', 'epicforms' ) }</Button>
          <span className="logs-page__note">{ __( 'Logs older than 30 days are deleted.', 'epicforms' ) }</span>
        </div>
        { daysFailed && <p className="logs-page__error" role="alert">{ __( 'Couldn’t list the log files. Reload the page to try again.', 'epicforms' ) }</p> }
        </div>
      </Panel>
    </div>
  )
}
