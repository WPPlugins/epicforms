/**
 * A form's conversion tracking settings (`form.tracking`), shared by the
 * editor and the public form. The server keeps the same shape and rules in
 * Epicformbuilder_Models_Form_Json_Tracking.
 */

export type TrackingSettings = {
  dataLayer: boolean   // window.dataLayer push + the epicforms:submitted DOM event
  gtag: boolean        // gtag( 'event', 'generate_lead' ) when the page has gtag.js
  metaPixel: boolean   // fbq( 'track', 'Lead' ) when the page has the Meta Pixel
  event: string        // dataLayer event name; '' = DEFAULT_EVENT
}

export const DEFAULT_EVENT = 'epicforms_submit'

export const EVENT_NAME_MAX = 40

const EVENT_PATTERN = new RegExp( `^[A-Za-z0-9_-]{1,${ EVENT_NAME_MAX }}$` )

export const TRACKING_DEFAULTS: TrackingSettings = Object.freeze( {
  dataLayer: true,
  gtag: true,
  metaPixel: true,
  event: '',
} )

/** Letters, digits, underscores and dashes, 1 to 40 characters. */
export function isValidEventName( name: unknown ): boolean {
  return 'string' === typeof name && EVENT_PATTERN.test( name )
}

/** The form's settings with every key present; anything missing or of the wrong type keeps its default. */
export function trackingSettings( form: { tracking?: unknown } | null | undefined ): TrackingSettings {
  const raw = ( form?.tracking ?? {} ) as Record<string, unknown>
  const flag = ( key: 'dataLayer' | 'gtag' | 'metaPixel' ) => 'boolean' === typeof raw[ key ] ? raw[ key ] as boolean : TRACKING_DEFAULTS[ key ]

  return {
    dataLayer: flag( 'dataLayer' ),
    gtag: flag( 'gtag' ),
    metaPixel: flag( 'metaPixel' ),
    event: 'string' === typeof raw.event ? raw.event : '',
  }
}

/** The dataLayer event name to push: the form's own when valid, else DEFAULT_EVENT. */
export function eventName( settings: TrackingSettings ): string {
  return isValidEventName( settings.event ) ? settings.event : DEFAULT_EVENT
}
