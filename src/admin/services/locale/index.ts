import { toZonedTime } from 'date-fns-tz'

/**
 * The admin's language as a BCP 47 tag ("de_DE_formal" → "de-DE"): the
 * WordPress user's locale from the admin config, which is also the language
 * the dashboard's strings are translated into. Undefined (the browser's
 * language) when it's missing or the browser doesn't know it.
 *
 * @since 1.7.0
 */
export function adminLocale (): string | undefined {
  const wp = ( window as any ).__EPICFORMBUILDER__?.__USER__?.settings?.locale

  if ( 'string' !== typeof wp || '' === wp ) {
    return undefined
  }

  const tag = wp.split( '_' ).slice( 0, 2 ).join( '-' )

  try {
    return Intl.NumberFormat.supportedLocalesOf( tag ).length ? tag : undefined
  } catch {
    return undefined
  }
}

/**
 * A whole number the admin's language way: "1,234" in English, "1.234" in German.
 *
 * @since 1.7.0
 */
export function formatNumber ( n: number ): string {
  return new Intl.NumberFormat( adminLocale() ).format( n )
}

/** The site's time zone from the admin config: a name, or an offset such as "+05:30". */
const siteTimezone = (): string => ( window as any ).__EPICFORMBUILDER__?.__USER__?.settings?.timezone || 'UTC'

/* A calendar day "2026-12-08" as that day's UTC midnight, or null. */
const dayDate = ( day: string ): Date | null => {
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec( String( day ) )

  return m ? new Date( Date.UTC( Number( m[ 1 ] ), Number( m[ 2 ] ) - 1, Number( m[ 3 ] ) ) ) : null
}

/* A moment's wall-clock time on the site's clock, as the same fields in UTC:
   Intl then formats it with timeZone UTC, which works for offset zones too. */
const siteWallClock = ( moment: Date ): Date => {
  const z = toZonedTime( moment, siteTimezone() )

  return new Date( Date.UTC( z.getFullYear(), z.getMonth(), z.getDate(), z.getHours(), z.getMinutes(), z.getSeconds() ) )
}

const formatter = ( options: Intl.DateTimeFormatOptions ) => new Intl.DateTimeFormat( adminLocale(), { ...options, timeZone: 'UTC' } )

/**
 * A calendar day ("2026-12-08") in the admin's language: day and month
 * names, order and punctuation from the WordPress locale. A day it can't
 * read is returned as it is.
 *
 * @since 1.7.0
 */
export function formatDay ( day: string, options: Intl.DateTimeFormatOptions ): string {
  const date = dayDate( day )

  return date ? formatter( options ).format( date ) : String( day )
}

/**
 * Two calendar days as one range in the admin's language ("9 Nov – 8 Dec
 * 2026"; the year once when both share it).
 *
 * @since 1.7.0
 */
export function formatDayRange ( first: string, last: string, options: Intl.DateTimeFormatOptions = { day: 'numeric', month: 'short', year: 'numeric' } ): string {
  const a = dayDate( first )
  const b = dayDate( last )

  if ( ! a || ! b ) {
    return ''
  }

  const f = formatter( options )

  return 'function' === typeof ( f as any ).formatRange
    ? ( f as any ).formatRange( a, b )
    : `${ f.format( a ) } – ${ f.format( b ) }`
}

/**
 * A moment, on the site's clock, in the admin's language.
 *
 * @since 1.7.0
 */
export function formatMoment ( moment: Date, options: Intl.DateTimeFormatOptions ): string {
  return isNaN( moment.getTime() ) ? '' : formatter( options ).format( siteWallClock( moment ) )
}

/**
 * The site's calendar day ("2026-12-08") a moment falls on.
 *
 * @since 1.7.0
 */
export function siteDay ( moment: Date ): string {
  return isNaN( moment.getTime() ) ? '' : siteWallClock( moment ).toISOString().slice( 0, 10 )
}
