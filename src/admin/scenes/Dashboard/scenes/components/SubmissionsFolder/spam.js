import { deleteSubmission } from '../../../../../services/api'

/* Plain-language labels for why an entry is in the spam folder. An add-on's
   own reason is shown as it is. */
const REASONS = {
  honeypot: 'Filled in the hidden spam-trap field',
  too_fast: 'Sent too soon after the form loaded',
  manual: 'Marked as spam by you',
  turnstile: 'Cloudflare Turnstile didn\'t pass it',
  hcaptcha: 'hCaptcha didn\'t pass it',
  recaptcha: 'reCAPTCHA didn\'t pass it',
  captcha_missing: 'Sent without the spam check running',
  captcha_unsure: 'The spam check wasn\'t sure about the sender',
}

/* The provider a captcha-caught entry names, for the "couldn't be checked"
   note on an inbox entry. */
const CHECKS = {
  turnstile: 'Cloudflare Turnstile',
  hcaptcha: 'hCaptcha',
  recaptcha: 'reCAPTCHA',
}

/* The note on an inbox entry whose spam protection couldn't be checked. */
export function uncheckedLabel ( unchecked ) {
  if ( ! unchecked ) return ''
  if ( 'quota' === unchecked.reason ) {
    return 'Not checked for spam, so this entry was kept in your inbox. Google’s free monthly limit is used up: turn on billing in Google Cloud, or switch to Turnstile or hCaptcha in Settings → Spam protection.'
  }
  const name = unchecked.name || CHECKS[ unchecked.provider ] || 'The spam protection check'
  return `Not checked for spam: ${ name } couldn't be reached or reported a problem with your keys, so this entry was kept in your inbox.`
}

export function spamReasonLabel ( reason ) {
  return REASONS[ reason ] || `Flagged as spam (${ reason })`
}

export const SPAM_RETENTION_NOTE = 'Spam is deleted for good after 30 days.'

/* Total entries in a day-grouped list, as the inbox endpoints return it. */
export function countGrouped ( grouped ) {
  return Object.values( grouped || {} ).reduce( ( acc, list ) => acc + list.length, 0 )
}

/* Appends a further page to a day-grouped list. */
export function mergeGrouped ( current, page ) {
  return Object.keys( page || {} ).reduce( ( acc, day ) => ( {
    ...acc,
    [ day ]: ( acc[ day ] || [] ).concat( page[ day ] ),
  } ), { ...( current || {} ) } )
}

/* Drops one entry from a day-grouped list, and any day left empty. */
export function withoutEntry ( grouped, uid ) {
  return Object.keys( grouped || {} ).reduce( ( acc, day ) => {
    const list = grouped[ day ].filter( s => s.uid !== uid )
    return list.length ? { ...acc, [ day ]: list } : acc
  }, {} )
}

/* Changes one entry of a day-grouped list. */
export function updateEntry ( grouped, uid, change ) {
  return Object.keys( grouped || {} ).reduce( ( acc, day ) => ( {
    ...acc,
    [ day ]: grouped[ day ].map( s => s.uid === uid ? { ...s, ...change } : s ),
  } ), {} )
}

/**
 * Asks, then deletes a spam entry for good. When its uploaded files can't be
 * removed the entry stays, and the owner is asked whether to delete it anyway
 * and leave the files in storage.
 *
 * @param openPopup   From usePopup().
 * @param uid         The entry.
 * @param onDeleted   Called once the entry is gone.
 * @param onFilesKept Called when the entry stayed because of its files.
 */
export function confirmDeleteSpam ( openPopup, uid, onDeleted, onFilesKept = () => {} ) {
  openPopup( {
    type: 'confirm',
    title: 'Delete spam entry',
    description: 'Delete this entry and its uploaded files for good? This can\'t be undone.',
    confirmLabel: 'Yes, delete',
    onConfirm: async () => {
      const response = await deleteSubmission( uid )

      if ( response?.result ) {
        onDeleted( uid )
        return
      }

      if ( Array.isArray( response?.filesKept ) && response.filesKept.length ) {
        onFilesKept( uid )
        // After this popup has closed.
        setTimeout( () => confirmDeleteAnyway( openPopup, uid, response.filesKept, onDeleted ), 0 )
        return
      }

      throw new Error( response?.message || 'The entry could not be deleted.' )
    },
  } )
}

function confirmDeleteAnyway ( openPopup, uid, files, onDeleted ) {
  openPopup( {
    type: 'confirm',
    title: 'Files couldn\'t be removed',
    description: `These uploaded files couldn't be removed from storage: ${ files.join( ', ' ) }. `
      + 'Delete the entry anyway? The files will be left in storage, and this entry is the only record of where they are.',
    confirmLabel: 'Delete anyway',
    cancelLabel: 'Keep the entry',
    onConfirm: async () => {
      const response = await deleteSubmission( uid, true )

      if ( ! response?.result ) {
        throw new Error( response?.message || 'The entry could not be deleted.' )
      }

      onDeleted( uid )
    },
  } )
}
