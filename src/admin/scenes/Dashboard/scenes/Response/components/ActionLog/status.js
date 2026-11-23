/*
 * Wording for the entry page's email status list. Honest only: `sent` means
 * the site's mail system (or the service an add-on posts to) accepted it,
 * never that it was delivered or reached an inbox.
 */

const SKIPPED = {
  skipped: 'Not sent',
  skipped_condition: 'Not sent: condition not met',
  skipped_spam: 'Not sent: marked as spam',
  skipped_no_recipient: 'Not sent: no email address was given',
}

/** The status of one row, in plain words. */
export function statusLabel ( row ) {
  switch ( row?.status ) {
    case 'sent':
      return row.email ? 'Sent to your mail server' : 'Sent'
    case 'failed':
      return 'Failed'
    default:
      return SKIPPED[ row?.status ] || 'Unknown'
  }
}

/** Text colour for a status. */
export function statusColor ( status ) {
  if ( 'sent' === status ) return '#15803d'
  if ( 'failed' === status ) return '#b91c1c'
  return '#64748b'
}

/** The list's heading: "Emails" unless an add-on's action is in it. */
export function heading ( rows ) {
  return ( rows || [] ).every( row => row.email ) ? 'Emails' : 'Emails and other actions'
}

/**
 * What the owner is told after a resend, from the row it returned. A row's
 * reason already shows under it, so the notice never repeats it.
 */
export function resendNotice ( row ) {
  if ( ! row ) return ''
  if ( 'sent' === row.status ) return row.email ? 'Sent to your mail server again.' : 'Sent again.'
  if ( 'failed' === row.status ) return 'It failed again. See the reason above.'
  return statusLabel( row ) + '.'
}
