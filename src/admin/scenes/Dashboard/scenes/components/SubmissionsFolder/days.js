import { __ } from '@wordpress/i18n'

import { formatDay } from '../../../../../services/locale'

const MONTHS = [ 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' ]

/**
 * The heading of a day group. The server keys each day in the site's time
 * zone as "today 8 Dec 2026", "yesterday 7 Dec 2026" or "Monday 7 Dec 2026";
 * this reads "Today · Tuesday 8 Dec · 3", the date in the admin's language.
 * The year shows only when it isn't this year. A key it can't read is shown
 * as it is.
 *
 * @since 1.7.0
 */
export function dayHeading ( key, count, now = new Date() ) {
  const match = /^(\S+) (\d{1,2}) ([A-Za-z]{3}) (\d{4})$/.exec( String( key || '' ) )
  const month = match ? MONTHS.indexOf( match[ 3 ] ) : -1

  if ( ! match || -1 === month ) {
    return `${ key } · ${ count }`
  }

  const day = `${ match[ 4 ] }-${ String( month + 1 ).padStart( 2, '0' ) }-${ match[ 2 ].padStart( 2, '0' ) }`
  const date = formatDay( day, Number( match[ 4 ] ) === now.getFullYear()
    ? { weekday: 'long', day: 'numeric', month: 'short' }
    : { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' } )
  const word = match[ 1 ].toLowerCase()
  const parts = 'today' === word
    ? [ __( 'Today', 'epicforms' ), date ]
    : 'yesterday' === word
      ? [ __( 'Yesterday', 'epicforms' ), date ]
      : [ date ]

  return [ ...parts, String( count ) ].join( ' · ' )
}
