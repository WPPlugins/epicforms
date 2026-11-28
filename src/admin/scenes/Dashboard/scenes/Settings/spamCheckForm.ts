/* Checks for the Settings → Spam protection keys form, before it is sent. */

export type SpamCheckDraft = {
  service: '' | 'turnstile' | 'hcaptcha' | 'recaptcha'
  siteKey: string
  secret: string
  threshold: number | string
}

const blank = ( value: unknown ): boolean => 'string' !== typeof value || '' === value.trim()

/**
 * What's missing from the draft, or null.
 *
 * @param hasSecret A secret for this same service is already saved.
 */
export function spamCheckProblem ( draft: SpamCheckDraft, hasSecret: boolean ): string | null {
  if ( '' === draft.service ) return null
  if ( blank( draft.siteKey ) ) return 'Add the site key.'
  if ( blank( draft.secret ) && ! hasSecret ) return 'Add the secret key.'

  if ( 'recaptcha' === draft.service ) {
    const threshold = '' === draft.threshold ? NaN : Number( draft.threshold )
    if ( ! ( threshold >= 0 && threshold <= 1 ) ) return 'Choose a score between 0.0 and 1.0.'
  }

  return null
}

/** What Save says after the keys were saved, by what the check found. */
export function savedMessage ( check: string, name: string ): { ok: boolean, text: string } {
  if ( 'valid' === check ) return { ok: true, text: `✓ Keys checked with ${ name }` }
  if ( 'unreachable' === check ) return { ok: true, text: `Saved. ${ name } couldn’t be reached to check the keys.` }
  return { ok: true, text: `Saved, but ${ name } couldn’t confirm the keys from this page. Check that this site’s domain is allowed for the site key.` }
}

/** Switching to None while published forms use the check needs a yes first. */
export function needsNoneConfirmation ( draft: SpamCheckDraft, saved: { service: string, formsUsing: number } ): boolean {
  return '' === draft.service && '' !== saved.service && saved.formsUsing > 0
}

export function noneConfirmation ( formsUsing: number ): string {
  return 1 === formsUsing
    ? '1 published form uses the spam check. It will stop being checked until you add keys again.'
    : `${ formsUsing } published forms use the spam check. They will stop being checked until you add keys again.`
}
