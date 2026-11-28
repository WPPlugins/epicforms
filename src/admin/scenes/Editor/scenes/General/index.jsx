import React from 'react'
import { useDispatch, useSelector } from 'react-redux'
import {
  getFormSelector,
  updateFormTitle,
  updateFormDescription,
  updateFormTracking,
  updateFormAddon,
} from '@epicformbuilder/admin/data'
import { DEFAULT_EVENT, EVENT_NAME_MAX, trackingSettings } from '@epicformbuilder/common/services/ConversionTracking'
import { AddonFormSettings } from '../../../../components/AddonSlots'
import { addonFormSettings } from '../../../../components/AddonSlots/formSettings'
import { generalSections, sectionDomId } from './sections'
import SectionNav from './SectionNav'
import validateTracking from './validateTracking'
import Availability from './Availability'
import StandalonePage from './StandalonePage'
import { featureEnabled } from '../../../../services/features'

/* One switch of the Conversion tracking section. */
function TrackingSwitch( { id, checked, onChange, children } ) {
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

/* One titled card of the General tab, with the id the section list scrolls to. */
function Card( { id, title, children } ) {
  return (
    <section id={ sectionDomId( id ) } className="general-card" aria-labelledby={ `${ sectionDomId( id ) }-title` }>
      <h2 id={ `${ sectionDomId( id ) }-title` } className="general-card__title">{ title }</h2>
      { children }
    </section>
  )
}

export default function General() {

  const form = useSelector( getFormSelector )
  const dispatch = useDispatch()
  const tracking = trackingSettings( form )
  const setTracking = property => value => dispatch( updateFormTracking( property, value ) )
  const eventError = validateTracking( form )
  const addonSections = addonFormSettings().filter( section => section.Component )
  const sections = generalSections( addonSections.map( ( { id, title } ) => ( { id, title } ) ) )
    .filter( section => 'form-page' !== section.id || featureEnabled( 'formPages' ) )
  const title = id => sections.find( s => s.id === id ).title
  const eventCustomised = '' !== ( tracking.event ?? '' ) && DEFAULT_EVENT !== tracking.event

  return (
    <div className="editor-wrapper editor-wrapper_general">
      <SectionNav sections={ sections }/>
      <div className="general-cards">
        <Card id="details" title={ title( 'details' ) }>
          <div className="constructor__component-description">
            For your reference only, not shown on the form.
          </div>
          <div className="constructor__component-title">
            <label htmlFor="general-form-name">Form name</label>
          </div>
          <input
            id="general-form-name"
            type="text"
            className="input-default input-default_light"
            value={ form.title }
            onChange={ e => dispatch( updateFormTitle( e.target.value ) )}
          />
          <div className="constructor__component-description">
            With conversion tracking on, your analytics tools receive it as the form title.
          </div>

          <br/>

          <div className="constructor__component-title">
            <label htmlFor="general-form-description">Description</label>
          </div>
          <textarea
            id="general-form-description"
            className="input-default input-default_light"
            value={ form.description ?? '' }
            onChange={ e => dispatch( updateFormDescription( e.target.value ) )}
          />
          <div className="constructor__component-description">
            Notes that help you remember what the form is for.
          </div>
        </Card>

        <Card id="availability" title={ title( 'availability' ) }>
          <Availability/>
        </Card>

        { featureEnabled( 'formPages' ) && (
          <Card id="form-page" title={ title( 'form-page' ) }>
            <StandalonePage formId={ form.id }/>
          </Card>
        ) }

        <Card id="tracking" title={ title( 'tracking' ) }>
          <div className="constructor__component-description">
            When a submission goes through, the form tells the tracking tools already on your site: the form’s ID and name, and for a payment the amount and currency. Never the visitor’s answers. Epic Forms doesn’t add any tracking code itself.
          </div>

          <TrackingSwitch id="tracking-data-layer" checked={ tracking.dataLayer } onChange={ setTracking( 'dataLayer' ) }>
            Google Tag Manager: add an event to the dataLayer (and the <code>epicforms:submitted</code> page event for your own code)
          </TrackingSwitch>
          <TrackingSwitch id="tracking-gtag" checked={ tracking.gtag } onChange={ setTracking( 'gtag' ) }>
            Google Analytics and Google Ads: send a <code>generate_lead</code> event when the page has the Google tag (gtag.js)
          </TrackingSwitch>
          <TrackingSwitch id="tracking-meta-pixel" checked={ tracking.metaPixel } onChange={ setTracking( 'metaPixel' ) }>
            Meta Pixel: send a <code>Lead</code> event when the page has the Pixel
          </TrackingSwitch>

          <div className="constructor__component-description">
            Count each lead once: if Google Tag Manager already sends this event to Google Analytics, turn off the Google tag switch.
          </div>

          <details className="general-advanced" open={ eventCustomised || Boolean( eventError ) }>
            <summary>Advanced</summary>
            <div className="constructor__component-title">
              <label htmlFor="tracking-event-name">dataLayer event name</label>
            </div>
            <input
              id="tracking-event-name"
              type="text"
              className="input-default input-default_light"
              value={ tracking.event }
              placeholder={ DEFAULT_EVENT }
              maxLength={ EVENT_NAME_MAX }
              disabled={ ! tracking.dataLayer }
              aria-invalid={ eventError ? 'true' : undefined }
              onChange={ e => setTracking( 'event' )( e.target.value.trim() ) }
            />
            { eventError && <span className="input-error general-tracking__error">{ eventError }</span> }
            <div className="constructor__component-description">
              Leave empty to use <code>{ DEFAULT_EVENT }</code>. Letters, digits, underscores and dashes only. In Google Tag Manager, a Custom Event trigger with this name fires on each submission.
            </div>
          </details>
        </Card>

        <AddonFormSettings form={ form } updateAddon={ ( name, value ) => dispatch( updateFormAddon( name, value ) ) }/>
      </div>
    </div>
  )
}
