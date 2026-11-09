import { eventName, trackingSettings } from '../../../common/services/ConversionTracking'

/** The DOM event dispatched on the <form> element (it bubbles to document). */
export const SUBMITTED_EVENT = 'epicforms:submitted'

/** The longest a visitor waits for the tracking tools before a Redirect goes ahead. */
export const MAX_WAIT_MS = 800

/** The Meta Pixel has no "sent" callback: a Redirect gives it this long. */
export const PIXEL_WAIT_MS = 300

/**
 * What a conversion says about the submission. Never any answer: the form's
 * id and title, and for a payment the amount and its currency.
 */
export type Conversion = {
  form_id: string
  form_title: string
  value?: number       // in the currency's main unit, e.g. 49.99
  currency?: string    // ISO 4217, upper case
}

type Money = { value: number, currency: string }
type ConversionValue = ( value: unknown, field: any, form: unknown ) => Money | null | undefined
type Plugins = { getPlugin: ( name: string ) => { conversionValue?: ConversionValue } | null | undefined }
type Win = Window & { dataLayer?: any, gtag?: unknown, fbq?: unknown, google_tag_manager?: unknown }

const wait = ( ms: number ) => new Promise<void>( resolve => setTimeout( resolve, ms ) )

/** A finite, non-negative amount and a three-letter currency code, or null. */
function money( candidate: unknown ): Money | null {
  const { value, currency } = ( candidate ?? {} ) as Record<string, unknown>

  if ( 'number' !== typeof value || ! Number.isFinite( value ) || value < 0 ) return null
  if ( 'string' !== typeof currency || ! /^[A-Za-z]{3}$/.test( currency ) ) return null

  return { value, currency: currency.toUpperCase() }
}

/**
 * The conversion for a submission that just succeeded. The amount comes from
 * the add-on that owns a sent field (PublicPart.conversionValue, e.g. a
 * payment field); the first one that answers wins. A throwing add-on is
 * logged and skipped.
 */
export function conversionDetail( form: any, values: Record<string, unknown>, plugins: Plugins ): Conversion {
  const detail: Conversion = { form_id: String( form?.id ?? '' ), form_title: String( form?.title ?? '' ) }
  const fields = [ ...( form?.steps ?? [] ).flatMap( ( s: any ) => s?.fields ?? [] ), ...( form?.pinned ?? [] ) ]

  for ( const field of fields ) {
    if ( ! field?.id || ! Object.prototype.hasOwnProperty.call( values ?? {}, field.id ) ) continue

    const contribute = plugins.getPlugin( field.component )?.conversionValue
    if ( 'function' !== typeof contribute ) continue

    let paid: Money | null = null
    try {
      paid = money( contribute( values[ field.id ], field, form ) )
    } catch ( error ) {
      console.error( `EpicForms: conversionValue of "${ field.component }" failed`, error )
    }

    if ( paid ) return { ...detail, ...paid }
  }

  return detail
}

/** Calls fn once, whichever of its callers comes first. */
function once( fn: () => void ): () => void {
  let done = false
  return () => { if ( ! done ) { done = true; fn() } }
}

/**
 * Announces a successful submission to the tracking tools already on the
 * page, as the form's `tracking` settings allow:
 *
 * - `window.dataLayer.push( { event, epicforms: { form_id, form_title, value, currency } } )`
 *   and a bubbling `epicforms:submitted` CustomEvent on the <form> element;
 * - `gtag( 'event', 'generate_lead', … )` when `window.gtag` is a function;
 * - `fbq( 'track', 'Lead', … )` when `window.fbq` is a function.
 *
 * Loads nothing and sends nothing itself. A tool that throws doesn't stop
 * the others. Resolves once the tools say they have sent it (GTM's
 * `eventCallback`, gtag's `event_callback`; the Pixel gets PIXEL_WAIT_MS),
 * or after MAX_WAIT_MS at most; it never rejects.
 */
export function trackConversion( form: any, element: EventTarget | null, values: Record<string, unknown>, plugins: Plugins, win: Win = window as Win ): Promise<void> {
  const settings = trackingSettings( form )
  const detail = conversionDetail( form, values, plugins )
  const paid = undefined !== detail.value ? { value: detail.value, currency: detail.currency } : {}
  const sent: Promise<void>[] = []

  /* Runs one tool's call; what it then waits for counts only if the call
     didn't throw (a callback that will never come would hold a Redirect). */
  const attempt = ( tool: string, call: () => Promise<void> | void ) => {
    try {
      const waiting = call()
      if ( waiting ) sent.push( waiting )
    } catch ( error ) {
      console.error( `EpicForms: conversion tracking (${ tool }) failed`, error )
    }
  }

  const callback = () => {
    let resolve = () => {}
    const promise = new Promise<void>( r => { resolve = r } )
    return { promise, done: once( resolve ) }
  }

  if ( settings.dataLayer ) {
    attempt( 'dataLayer', () => {
      win.dataLayer = win.dataLayer || []
      if ( 'function' !== typeof win.dataLayer.push ) return

      /* GTM merges pushes into one data model: value and currency are always
         set (undefined when there's no payment), so a later lead never
         reports an earlier one's amount. */
      const push: Record<string, unknown> = {
        event: eventName( settings ),
        epicforms: { form_id: detail.form_id, form_title: detail.form_title, value: detail.value, currency: detail.currency },
      }

      // Only a loaded container calls eventCallback; a plain array never would.
      const container = win.google_tag_manager ? callback() : null
      if ( container ) {
        push.eventCallback = container.done
        push.eventTimeout = MAX_WAIT_MS
      }

      win.dataLayer.push( push )

      return container?.promise
    } )

    attempt( 'DOM event', () => {
      const target = element ?? win.document
      target.dispatchEvent( new CustomEvent( SUBMITTED_EVENT, { bubbles: true, detail: { ...detail } } ) )
    } )
  }

  if ( settings.gtag && 'function' === typeof win.gtag ) {
    const gtag = win.gtag as ( ...args: unknown[] ) => void
    attempt( 'gtag', () => {
      const { promise, done } = callback()
      gtag( 'event', 'generate_lead', {
        form_id: detail.form_id,
        form_title: detail.form_title,
        ...paid,
        transport_type: 'beacon',
        event_callback: done,
        event_timeout: MAX_WAIT_MS,
      } )

      return promise
    } )
  }

  if ( settings.metaPixel && 'function' === typeof win.fbq ) {
    const fbq = win.fbq as ( ...args: unknown[] ) => void
    attempt( 'Meta Pixel', () => {
      fbq( 'track', 'Lead', { content_name: detail.form_title, ...paid } )

      return wait( PIXEL_WAIT_MS )
    } )
  }

  return 0 === sent.length
    ? Promise.resolve()
    : Promise.race( [ Promise.all( sent ).then( () => undefined ), wait( MAX_WAIT_MS ) ] )
}

/**
 * trackConversion() at most once per submission token: a spent token is the
 * mark of one real submission, so a second success report for the same one
 * (a double click that got through, a re-render) announces nothing.
 */
export function conversionTracker() {
  let last: string | null = null

  return ( token: string | null | undefined, ...args: Parameters<typeof trackConversion> ): Promise<void> => {
    if ( ! token || token === last ) return Promise.resolve()
    last = token

    return trackConversion( ...args )
  }
}
