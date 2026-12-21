import React, { useEffect, useState } from 'react'
import { useParams } from 'react-router'
import { __, sprintf } from '@wordpress/i18n'

import { fetchFormStatistics } from '../../../../../../services/api'
import { Panel, PanelHead, PeriodSelect, periodRange, siteToday } from '../../../../../../components/Kit'
import { formatDay, formatDayRange } from '../../../../../../services/locale'
import Bars from './Bars'
import ChoiceBars from './ChoiceBars'
import './statistics.scss'

/**
 * The four numbers over a series of days: total, average per day (one
 * decimal), and the busiest day (null when nothing came in).
 *
 * @since 1.7.0
 */
export function summarise ( series ) {
  const total = series.reduce( ( acc, p ) => acc + p.value, 0 )
  const average = series.length ? ( total / series.length ).toFixed( 1 ) : '0.0'
  const busiest = 0 === total
    ? null
    : series.reduce( ( best, p ) => ( p.value > best.value ? p : best ), series[ 0 ] )

  return { total, average, busiest: busiest ? { day: busiest.day, value: busiest.value } : null }
}

/* "9 Nov – 8 Dec 2026", in the admin's language. */
const rangeLabel = ( start, end ) => formatDayRange( start, end )

function Kpi ( { label, value, hint } ) {
  return (
    <div className="ef-kpi">
      <div className="ef-kpi__label">{ label }</div>
      <div className="ef-kpi__value">{ value }</div>
      <div className="ef-kpi__hint">{ hint }</div>
    </div>
  )
}

export default function Statistics () {
  const { uid } = useParams()
  const [ period, setPeriod ] = useState( () => ( { preset: '30', ...periodRange( '30', siteToday() ) } ) )
  const [ data, setData ] = useState( null )
  const [ failed, setFailed ] = useState( false )
  const [ invalid, setInvalid ] = useState( false )

  useEffect( () => {
    let live = true
    setFailed( false )
    fetchFormStatistics( uid, period.start, period.end )
      .then( body => live && setData( body ) )
      .catch( () => {
        if ( live ) {
          setData( null )
          setFailed( true )
        }
      } )
    return () => { live = false }
  }, [ uid, period.start, period.end ] )

  const series = Object.entries( data?.submissions || {} ).map( ( [ day, value ] ) => ( { day, value: Number( value ) || 0 } ) )
  const { total, average, busiest } = summarise( series )

  return (
    <>
      <Panel>
        <PanelHead title={ __( 'Submissions', 'epicforms' ) }>
          <PeriodSelect id="ef-statistics-period" value={ period } onChange={ setPeriod } onInvalid={ setInvalid } />
        </PanelHead>
        { failed && <p className="ef-error ef-statistics__error" role="alert">{ __( 'The statistics couldn’t be loaded. Reload the page to try again.', 'epicforms' ) }</p> }
        { data && ! invalid && (
          <>
            <div className="ef-kpis">
              <Kpi label={ __( 'Submissions', 'epicforms' ) } value={ total } hint={ rangeLabel( period.start, period.end ) } />
              <Kpi
                label={ __( 'Per day, on average', 'epicforms' ) }
                value={ average }
                hint={ sprintf( __( 'over %d days', 'epicforms' ), series.length ) }
              />
              <Kpi
                label={ __( 'Busiest day', 'epicforms' ) }
                value={ busiest ? busiest.value : '—' }
                hint={ busiest ? formatDay( busiest.day, { weekday: 'long', day: 'numeric', month: 'short' } ) : '' }
              />
              <Kpi label={ __( 'Marked as spam', 'epicforms' ) } value={ Number( data.spam ) || 0 } hint={ __( 'not counted above', 'epicforms' ) } />
            </div>
            <div className="ef-chart">
              <Bars series={ series } />
            </div>
          </>
        ) }
      </Panel>
      { ! invalid && 0 < ( data?.donuts || [] ).length && (
        <div className="ef-choices-grid">
          { data.donuts.map( ( d, i ) => <ChoiceBars key={ i } label={ d.label } options={ d.options } /> ) }
        </div>
      ) }
    </>
  )
}

