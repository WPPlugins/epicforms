import { fetchSettings } from '../services/api'

/**
 * What the editor knows about the site's spam check keys (Settings → Spam
 * protection): whether a service, a site key and a secret are set, never the
 * keys themselves. Seeded from the admin config, re-read when the editor's
 * window regains focus so keys added in another tab unblock Publish.
 */
export type SiteSpamCheck = {
  service: '' | 'turnstile' | 'hcaptcha' | 'recaptcha'
  siteKeySet: boolean
  secretSet: boolean
}

const SERVICES = [ 'turnstile', 'hcaptcha', 'recaptcha' ]

const normalise = ( raw: any ): SiteSpamCheck => ( {
  service: SERVICES.includes( raw?.service ) ? raw.service : '',
  siteKeySet: true === raw?.siteKeySet,
  secretSet: true === raw?.secretSet,
} )

let current: SiteSpamCheck | null = null
const listeners = new Set<() => void>()

export function getSpamCheck (): SiteSpamCheck {
  if ( null === current ) current = normalise( ( window as any )?.__EPICFORMBUILDER__?.__SPAM_CHECK__ )
  return current
}

export function setSpamCheck ( next: SiteSpamCheck ): void {
  const value = normalise( next )
  const before = getSpamCheck()
  current = value
  if ( before.service === value.service && before.siteKeySet === value.siteKeySet && before.secretSet === value.secretSet ) return
  listeners.forEach( fn => fn() )
}

export function subscribeSpamCheck ( fn: () => void ): () => void {
  listeners.add( fn )
  return () => { listeners.delete( fn ) }
}

/** Re-reads the site's keys from the settings; keeps what it knew when that fails. */
export async function refreshSpamCheck (): Promise<void> {
  try {
    const settings = await fetchSettings()
    const spamCheck = settings?.spam_check
    if ( ! spamCheck || 'object' !== typeof spamCheck ) return
    setSpamCheck( {
      service: spamCheck.service,
      siteKeySet: 'string' === typeof spamCheck.siteKey && '' !== spamCheck.siteKey,
      secretSet: true === spamCheck.hasSecret,
    } )
  } catch {
    // Offline or logged out: Publish keeps the last known answer.
  }
}

export function watchSpamCheckOnFocus (): () => void {
  const onFocus = () => { void refreshSpamCheck() }
  window.addEventListener( 'focus', onFocus )
  return () => window.removeEventListener( 'focus', onFocus )
}
