import React, { useEffect, useState } from 'react'
import { __ } from '@wordpress/i18n'
import { toZonedTime } from 'date-fns-tz'
// @ts-ignore The fork ships JSX sources without types.
import { DateRange } from 'react-date-range'
import 'react-date-range/src/styles.scss'
import 'react-date-range/src/theme/default.scss'

export type PeriodPreset = '7' | '30' | '90' | 'year' | 'custom'

export interface Period {
  preset: PeriodPreset
  /** Y-m-d */
  start: string
  /** Y-m-d */
  end: string
}

const MAX_DAYS = 366

const ymd = ( d: Date ): string =>
  d.getFullYear() + '-' + String( d.getMonth() + 1 ).padStart( 2, '0' ) + '-' + String( d.getDate() ).padStart( 2, '0' )

const parse = ( s: string ): Date | null => {
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec( s )

  return m ? new Date( Number( m[ 1 ] ), Number( m[ 2 ] ) - 1, Number( m[ 3 ] ) ) : null
}

/**
 * Today's date in the site's time zone.
 *
 * @since 1.7.0
 */
export function siteToday (): Date {
  const tz = ( window as any ).__EPICFORMBUILDER__?.__USER__?.settings?.timezone

  try {
    return tz ? toZonedTime( new Date(), tz ) : new Date()
  } catch {
    return new Date()
  }
}

/**
 * The dates a preset covers, ending today. "This year" starts on 1 January;
 * "Last N days" includes today.
 *
 * @since 1.7.0
 */
export function periodRange ( preset: Exclude<PeriodPreset, 'custom'> | string, today: Date ): { start: string, end: string } {
  const end = new Date( today.getFullYear(), today.getMonth(), today.getDate() )

  if ( 'year' === preset ) {
    return { start: ymd( new Date( end.getFullYear(), 0, 1 ) ), end: ymd( end ) }
  }

  const days = Number( preset ) || 30

  return { start: ymd( new Date( end.getFullYear(), end.getMonth(), end.getDate() - ( days - 1 ) ) ), end: ymd( end ) }
}

/**
 * Whether a custom range can be asked for: both dates set, the end on or
 * after the start, and no longer than a year.
 *
 * @since 1.7.0
 */
export function validRange ( start: string, end: string ): boolean {
  const from = parse( start )
  const to = parse( end )

  if ( ! from || ! to || to < from ) {
    return false
  }

  return Math.round( ( to.getTime() - from.getTime() ) / 86400000 ) + 1 <= MAX_DAYS
}

/**
 * The period menu: four presets and Custom dates…, which opens the calendar.
 * While the dates shown can't be asked for, `onChange` isn't called and
 * `onInvalid( true )` tells the page, so it doesn't act on the last good period.
 *
 * @since 1.7.0
 */
export default function PeriodSelect ( { value, onChange, id, onInvalid }: { value: Period, onChange: ( p: Period ) => void, id: string, onInvalid?: ( invalid: boolean ) => void } ) {
  const [ draft, setDraft ] = useState( { start: value.start, end: value.end } )
  const [ invalid, setInvalidState ] = useState( false )

  const setInvalid = ( next: boolean ) => {
    setInvalidState( next )
    onInvalid?.( next )
  }

  useEffect( () => {
    setDraft( { start: value.start, end: value.end } )
    setInvalid( false )
  }, [ value.start, value.end, value.preset ] )

  const pick = ( preset: PeriodPreset ) => {
    setInvalid( false )
    if ( 'custom' === preset ) {
      onChange( { preset, start: value.start, end: value.end } )
      return
    }

    onChange( { preset, ...periodRange( preset, siteToday() ) } )
  }

  const ask = ( start: string, end: string ) => {
    setDraft( { start, end } )

    if ( ! validRange( start, end ) ) {
      setInvalid( true )
      return
    }

    setInvalid( false )
    onChange( { preset: 'custom', start, end } )
  }

  const options: Array<[ PeriodPreset, string ]> = [
    [ '7', __( 'Last 7 days', 'epicforms' ) ],
    [ '30', __( 'Last 30 days', 'epicforms' ) ],
    [ '90', __( 'Last 90 days', 'epicforms' ) ],
    [ 'year', __( 'This year', 'epicforms' ) ],
    [ 'custom', __( 'Custom dates…', 'epicforms' ) ],
  ]

  const from = parse( draft.start ) ?? new Date()
  const to = parse( draft.end ) ?? from

  return (
    <div className="ef-period">
      <label className="screen-reader-text" htmlFor={ id }>{ __( 'Period', 'epicforms' ) }</label>
      <select id={ id } className="ef-select" value={ value.preset } onChange={ e => pick( e.target.value as PeriodPreset ) }>
        { options.map( ( [ key, label ] ) => <option key={ key } value={ key }>{ label }</option> ) }
      </select>
      { 'custom' === value.preset && (
        <div className="ef-period__custom">
          <div className="ef-period__inputs">
            <label className="ef-field">
              <span>{ __( 'From', 'epicforms' ) }</span>
              <input type="date" name={ id + '-start' } value={ draft.start } onChange={ e => ask( e.target.value, draft.end ) } />
            </label>
            <label className="ef-field">
              <span>{ __( 'To', 'epicforms' ) }</span>
              <input type="date" name={ id + '-end' } value={ draft.end } onChange={ e => ask( draft.start, e.target.value ) } />
            </label>
          </div>
          <DateRange
            ranges={ [ { startDate: from, endDate: to < from ? from : to, key: 'selection' } ] }
            onChange={ ( item: any ) => ask( ymd( item.selection.startDate ), ymd( item.selection.endDate ) ) }
            moveRangeOnFirstSelection={ false }
            months={ 1 }
          />
          { invalid && (
            <p className="ef-error" role="alert">{ __( 'Pick an end date on or after the start, within one year.', 'epicforms' ) }</p>
          ) }
        </div>
      ) }
    </div>
  )
}
