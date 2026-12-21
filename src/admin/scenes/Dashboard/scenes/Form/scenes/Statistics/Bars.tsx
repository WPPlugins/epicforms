import React from 'react'
import { __, sprintf } from '@wordpress/i18n'
import { formatDay } from '../../../../../../services/locale'

export interface BarPoint {
  /** Y-m-d */
  day: string
  value: number
}

const HEIGHT = 200
const BOTTOM = 24
const MAX_LABELS = 5

/**
 * The y-axis steps: whole numbers from 0 up to at least `max`, at most six
 * of them, never repeated.
 *
 * @since 1.7.0
 */
export function yTicks ( max: number ): number[] {
  const top = Math.max( 0, Math.ceil( Number( max ) || 0 ) )

  if ( 0 === top ) {
    return [ 0 ]
  }

  const step = Math.max( 1, Math.ceil( top / 5 ) )
  const ticks: number[] = []

  for ( let t = 0; t < top + step; t += step ) {
    ticks.push( t )
  }

  return ticks
}

/** "8 Dec" from "2026-12-08", in the admin's language. */
export function shortDay ( day: string ): string {
  return formatDay( day, { day: 'numeric', month: 'short' } )
}

/**
 * Daily bars, full width and 200px high. The last day is in the accent
 * colour; each bar's title reads "3 on 8 Dec". The bars are an SVG stretched
 * to the width; the axis labels are text beside it, so they never stretch.
 *
 * @since 1.7.0
 */
export default function Bars ( { series }: { series: BarPoint[] } ) {
  const ticks = yTicks( Math.max( 0, ...series.map( p => p.value ) ) )
  const top = ticks[ ticks.length - 1 ] || 1
  const plot = HEIGHT - BOTTOM
  const count = Math.max( 1, series.length )
  const every = Math.max( 1, Math.ceil( count / MAX_LABELS ) )
  const pct = ( v: number ) => `${ ( 100 * v ) / top }%`

  return (
    <div className="ef-bars" style={ { height: HEIGHT } } role="img" aria-label={ __( 'Submissions per day', 'epicforms' ) }>
      <div className="ef-bars__y" style={ { height: plot } } aria-hidden="true">
        { ticks.map( t => <span key={ t } style={ { bottom: pct( t ) } }>{ t }</span> ) }
      </div>
      <div className="ef-bars__plot">
        <div className="ef-bars__grid" style={ { height: plot } } aria-hidden="true">
          { ticks.map( t => <span key={ t } style={ { bottom: pct( t ) } } /> ) }
        </div>
        <svg width="100%" height={ plot } viewBox={ `0 0 ${ count * 10 } ${ top }` } preserveAspectRatio="none">
          { series.map( ( point, i ) => (
            <g key={ point.day } className={ 'ef-bar' + ( i === series.length - 1 ? ' ef-bar--last' : '' ) }>
              <title>{ sprintf( __( '%1$d on %2$s', 'epicforms' ), point.value, shortDay( point.day ) ) }</title>
              <rect x={ i * 10 + 1.5 } width="7" y={ top - point.value } height={ Math.max( 0, point.value ) } />
            </g>
          ) ) }
        </svg>
        <div className="ef-bars__x" aria-hidden="true">
          { series.map( ( point, i ) => 0 === ( count - 1 - i ) % every
            ? <span key={ point.day } style={ { left: `${ ( 100 * ( i + 0.5 ) ) / count }%` } }>{ shortDay( point.day ) }</span>
            : null ) }
        </div>
      </div>
    </div>
  )
}
