/**
 * A form's schedule and entry limit settings (`form.availability`), used by
 * the editor. They never reach the public form. The server keeps the same
 * shape and rules in Epicformbuilder_Models_Form_Json_Availability.
 */

export type TotalPeriod = 'lifetime' | 'day' | 'week' | 'month' | 'year'

export type PersonPeriod = 'ever' | 'day' | 'week' | 'month' | 'year'

export type Availability = {
  opensAt: string    // 'Y-m-d H:i' in the site's time zone, '' = no opening date
  closesAt: string   // same; '' = no closing date
  total: { enabled: boolean, count: number, period: TotalPeriod }
  person: { enabled: boolean, count: number, period: PersonPeriod, emailField: string }
  messages: {        // '' = the built-in text
    notOpen: string
    closed: string
    periodLimit: string
    personLimit: string
  }
}

const PERIODS = [ 'day', 'week', 'month', 'year' ]

export const AVAILABILITY_DEFAULTS: Availability = Object.freeze( {
  opensAt: '',
  closesAt: '',
  total: Object.freeze( { enabled: false, count: 100, period: 'lifetime' as const } ),
  person: Object.freeze( { enabled: false, count: 1, period: 'ever' as const, emailField: '' } ),
  messages: Object.freeze( { notOpen: '', closed: '', periodLimit: '', personLimit: '' } ),
} )

const DATE_PATTERN = /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/

const isRecord = ( value: unknown ): value is Record<string, unknown> => 'object' === typeof value && null !== value && ! Array.isArray( value )

const text = ( value: unknown ): string => 'string' === typeof value ? value : ''

const date = ( value: unknown ): string => 'string' === typeof value && DATE_PATTERN.test( value ) ? value : ''

const count = ( value: unknown, fallback: number ): number => 'number' === typeof value && Number.isFinite( value ) ? Math.max( 1, Math.floor( value ) ) : fallback

const period = <T extends string>( value: unknown, none: T, fallback: T ): T => value === none || PERIODS.includes( value as string ) ? value as T : fallback

/** The form's settings with every key present; anything missing or of the wrong type keeps its default. */
export function availabilitySettings( form: { availability?: unknown } | null | undefined ): Availability {
  const raw = isRecord( form?.availability ) ? form.availability : {}
  const total = isRecord( raw.total ) ? raw.total : {}
  const person = isRecord( raw.person ) ? raw.person : {}
  const messages = isRecord( raw.messages ) ? raw.messages : {}
  const d = AVAILABILITY_DEFAULTS

  return {
    opensAt: date( raw.opensAt ),
    closesAt: date( raw.closesAt ),
    total: {
      enabled: 'boolean' === typeof total.enabled ? total.enabled : d.total.enabled,
      count: count( total.count, d.total.count ),
      period: period( total.period, 'lifetime', d.total.period ),
    },
    person: {
      enabled: 'boolean' === typeof person.enabled ? person.enabled : d.person.enabled,
      count: count( person.count, d.person.count ),
      period: period( person.period, 'ever', d.person.period ),
      emailField: text( person.emailField ),
    },
    messages: {
      notOpen: text( messages.notOpen ),
      closed: text( messages.closed ),
      periodLimit: text( messages.periodLimit ),
      personLimit: text( messages.personLimit ),
    },
  }
}
