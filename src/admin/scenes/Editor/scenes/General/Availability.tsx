import React, { useEffect, useState } from 'react'
import DatePicker from 'react-datepicker'
import { useDispatch, useSelector } from 'react-redux'
// @ts-ignore: plain JS module
import { getFormSelector, updateFormAvailability } from '@epicformbuilder/admin/data'
import { availabilitySettings } from '@epicformbuilder/common/services/Availability'
import AcceptingSwitch from './AcceptingSwitch'
import { CLOSED_PLACEHOLDER, LIFETIME_LIMIT_MESSAGE_NOTE, NOT_OPEN_PLACEHOLDER, PERIOD_LIMIT_HINT, PERSON_LIMIT_PLACEHOLDER, PERSON_PERIODS, TOTAL_LIMIT_HINT, TOTAL_PERIODS, periodLimitPlaceholder } from './availabilityCopy'
import { chooseEmailField, emailFieldHint, emailFieldToAutoChoose, emailFields } from './emailFields'
import { fromPickerDate, toPickerDate } from './availabilityDate'

import 'react-datepicker/dist/react-datepicker.css'

function siteTimeZone(): string {
  return ( window as any ).__EPICFORMBUILDER__?.__USER__?.settings?.timezone ?? ''
}

function DateField( { id, label, value, onChange }: {
  id: string
  label: string
  value: string
  onChange: ( value: string ) => void
} ) {
  const zone = siteTimeZone()

  return (
    <>
      <div className="constructor__component-title">
        <label htmlFor={ id }>{ label }{ zone && ` (${ zone })` }</label>
      </div>
      <DatePicker
        id={ id }
        className="input-default input-default_light"
        wrapperClassName="general-availability__date"
        selected={ toPickerDate( value ) }
        onChange={ ( date: Date | null ) => onChange( fromPickerDate( date ) ) }
        showTimeSelect
        timeIntervals={ 15 }
        timeFormat="HH:mm"
        dateFormat="yyyy-MM-dd HH:mm"
        placeholderText="No date"
        isClearable
        autoComplete="off"
      />
    </>
  )
}

function LimitSwitch( { id, checked, onChange, children }: {
  id: string
  checked: boolean
  onChange: ( checked: boolean ) => void
  children: React.ReactNode
} ) {
  return (
    <div className="general-tracking__switch">
      <label className="switch" htmlFor={ id }>
        <input id={ id } type="checkbox" checked={ checked } onChange={ e => onChange( e.target.checked ) }/>
        <div className="slider round"/>
      </label>
      <label className="general-tracking__label" htmlFor={ id }>{ children }</label>
    </div>
  )
}

/* A whole number of entries. It keeps what the owner types, even an empty box
   or a 0 on the way to another number, and stores it as typed: a count that
   isn't a whole number of 1 or more blocks Publish until it is fixed. */
function CountInput( { id, label, value, onChange }: {
  id: string
  label: string
  value: unknown
  onChange: ( value: number | string ) => void
} ) {
  const [ text, setText ] = useState( String( value ) )

  // Follow the stored value when it changes from elsewhere (a reloaded form).
  useEffect( () => {
    if ( 'number' === typeof value && Number( text ) !== value ) setText( String( value ) )
  }, [ value ] )

  return (
    <input
      id={ id }
      type="number"
      min={ 1 }
      step={ 1 }
      className="input-default input-default_light general-availability__count"
      aria-label={ label }
      value={ text }
      onChange={ e => {
        setText( e.target.value )
        onChange( '' === e.target.value ? '' : Number( e.target.value ) )
      } }
    />
  )
}

function MessageField( { id, label, value, placeholder, onChange }: {
  id: string
  label: string
  value: string
  placeholder: string
  onChange: ( value: string ) => void
} ) {
  return (
    <>
      <div className="constructor__component-title">
        <label htmlFor={ id }>{ label }</label>
      </div>
      <textarea
        id={ id }
        className="input-default input-default_light"
        value={ value }
        placeholder={ placeholder }
        onChange={ e => onChange( e.target.value ) }
      />
    </>
  )
}

/* A limit's count as stored, so a half-typed number isn't shown as its default. */
function rawCount( form: any, group: 'total' | 'person', fallback: number ): unknown {
  const stored = form?.availability?.[ group ]
  return stored && 'count' in stored ? stored.count : fallback
}

/* The Availability section of the General tab: when the form opens and
   closes, how many entries it takes, and right under each of those the
   message visitors read when it stops them. */
export default function Availability() {
  const form = useSelector( getFormSelector )
  const dispatch = useDispatch()
  const settings = availabilitySettings( form )
  const emails = emailFields( form )
  const staleEmailField = '' !== settings.person.emailField && ! emails.some( field => field.id === settings.person.emailField )
  const set = ( path: string ) => ( value: unknown ) => dispatch( updateFormAvailability( path, value ) )

  return (
    <>
      <div className="constructor__component-description">
        When the form takes entries, and how many. Times are in your site&rsquo;s time zone. Each message is what visitors read when the form can&rsquo;t take their entry; leave it empty to use the text shown in it.
      </div>

      <AcceptingSwitch formId={ form.id }/>

      <br/>

      <DateField id="availability-opens-at" label="Opens" value={ settings.opensAt } onChange={ set( 'opensAt' ) }/>
      <MessageField id="availability-message-not-open" label="Before it opens" value={ settings.messages.notOpen } placeholder={ NOT_OPEN_PLACEHOLDER } onChange={ set( 'messages.notOpen' ) }/>
      <div className="constructor__component-description">
        <code>{ '{date}' }</code> is replaced by the opening date.
      </div>

      <br/>

      <DateField id="availability-closes-at" label="Closes" value={ settings.closesAt } onChange={ set( 'closesAt' ) }/>
      <MessageField id="availability-message-closed" label="When the form is closed" value={ settings.messages.closed } placeholder={ CLOSED_PLACEHOLDER } onChange={ set( 'messages.closed' ) }/>
      <div className="constructor__component-description">
        Shown when entries are switched off, after the closing date, and once a lifetime entry limit is reached.
      </div>

      <br/>

      <LimitSwitch id="availability-total-enabled" checked={ settings.total.enabled } onChange={ set( 'total.enabled' ) }>
        Limit total entries
      </LimitSwitch>
      { settings.total.enabled && (
        <div className="general-availability__row">
          <CountInput id="availability-total-count" label="Entries allowed" value={ rawCount( form, 'total', settings.total.count ) } onChange={ set( 'total.count' ) }/>
          <select
            className="input-default input-default_light"
            aria-label="Entries allowed over"
            value={ settings.total.period }
            onChange={ e => set( 'total.period' )( e.target.value ) }
          >
            { TOTAL_PERIODS.map( option => <option key={ option.value } value={ option.value }>{ option.label }</option> ) }
          </select>
        </div>
      ) }
      { settings.total.enabled && (
        <div className="constructor__component-description">
          { 'lifetime' === settings.total.period ? TOTAL_LIMIT_HINT : PERIOD_LIMIT_HINT }
        </div>
      ) }
      { settings.total.enabled && 'lifetime' !== settings.total.period && (
        <MessageField id="availability-message-period-limit" label="When the entry limit is reached" value={ settings.messages.periodLimit } placeholder={ periodLimitPlaceholder( settings.total.period ) } onChange={ set( 'messages.periodLimit' ) }/>
      ) }
      { settings.total.enabled && 'lifetime' === settings.total.period && (
        <div className="constructor__component-description">{ LIFETIME_LIMIT_MESSAGE_NOTE }</div>
      ) }

      <br/>

      <LimitSwitch id="availability-person-enabled" checked={ settings.person.enabled } onChange={ checked => {
        set( 'person.enabled' )( checked )
        const only = checked ? emailFieldToAutoChoose( emails, settings.person.emailField ) : ''
        if ( '' !== only ) dispatch( chooseEmailField( only ) )
      } }>
        Limit entries per person
      </LimitSwitch>
      { settings.person.enabled && (
        <>
          <div className="general-availability__row">
            <CountInput id="availability-person-count" label="Entries per person" value={ rawCount( form, 'person', settings.person.count ) } onChange={ set( 'person.count' ) }/>
            <select
              className="input-default input-default_light"
              aria-label="Entries per person over"
              value={ settings.person.period }
              onChange={ e => set( 'person.period' )( e.target.value ) }
            >
              { PERSON_PERIODS.map( option => <option key={ option.value } value={ option.value }>{ option.label }</option> ) }
            </select>
          </div>
          { ( emails.length > 0 || staleEmailField ) && (
            <>
              <div className="constructor__component-title">
                <label htmlFor="availability-person-email-field">Email field for guests</label>
              </div>
              <select
                id="availability-person-email-field"
                className="input-default input-default_light"
                value={ settings.person.emailField }
                onChange={ e => dispatch( chooseEmailField( e.target.value ) ) }
              >
                <option value="">None</option>
                { staleEmailField && <option value={ settings.person.emailField }>An email field that was removed</option> }
                { emails.map( field => <option key={ field.id } value={ field.id }>{ field.label }</option> ) }
              </select>
            </>
          ) }
          <div className="constructor__component-description">
            { emailFieldHint( emails, settings.person.emailField ) }
          </div>
        </>
      ) }

      { settings.person.enabled && (
        <MessageField id="availability-message-person-limit" label="When someone reaches their limit" value={ settings.messages.personLimit } placeholder={ PERSON_LIMIT_PLACEHOLDER } onChange={ set( 'messages.personLimit' ) }/>
      ) }
    </>
  )
}
