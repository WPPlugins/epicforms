import { format } from 'date-fns'

const PATTERN = /^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})$/

/**
 * The stored 'Y-m-d H:i' string is a wall-clock time in the site's time zone.
 * The picker works with Dates, so the string becomes a Date holding the same
 * wall-clock values in the browser's own zone (no zone conversion), and back.
 * '' or anything that isn't a real date is no date.
 */
export function toPickerDate( value: string ): Date | null {
  const match = PATTERN.exec( value )
  if ( ! match ) return null

  const [ year, month, day, hour, minute ] = match.slice( 1 ).map( Number )
  const date = new Date( year, month - 1, day, hour, minute )

  // new Date() rolls 2026-02-31 over to March; refuse it instead.
  if ( date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day || date.getHours() !== hour || date.getMinutes() !== minute ) {
    return null
  }

  return date
}

export function fromPickerDate( date: Date | null ): string {
  return null === date || Number.isNaN( date.getTime() ) ? '' : format( date, 'yyyy-MM-dd HH:mm' )
}
