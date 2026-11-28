/* The spam check services a site can use (Settings → Spam protection), in
   the order they are suggested: Turnstile first. The keys belong to the
   site, never to a form. */

export type SpamCheckService = 'turnstile' | 'hcaptcha' | 'recaptcha'

export interface SpamCheckServiceInfo {
  slug: SpamCheckService
  /** What the editor and its messages call it. */
  name: string
  /** Where the site owner gets the keys. */
  keysUrl: string
  keysWhere: string
}

export const SPAM_CHECK_SERVICES: SpamCheckServiceInfo[] = [
  {
    slug: 'turnstile',
    name: 'Cloudflare Turnstile',
    keysUrl: 'https://dash.cloudflare.com/?to=/:account/turnstile',
    keysWhere: 'In your Cloudflare dashboard, add a Turnstile widget for your site and choose Invisible as its widget mode. Cloudflare then requires your privacy policy to mention its Turnstile Privacy Addendum: the suggested text in Settings → Privacy → Policy Guide does.',
  },
  {
    slug: 'hcaptcha',
    name: 'hCaptcha',
    keysUrl: 'https://dashboard.hcaptcha.com/sites',
    keysWhere: 'Add your site in the hCaptcha dashboard for the site key; the secret key is in your account settings.',
  },
  {
    slug: 'recaptcha',
    name: 'Google reCAPTCHA v3',
    keysUrl: 'https://www.google.com/recaptcha/admin/create',
    keysWhere: 'Create a Score based (v3) key for your site in Google Cloud Fraud Defense (formerly reCAPTCHA). Use its site key here, and its legacy secret key as the secret. Google checks 10,000 entries a month free; above that, turn on billing in Google Cloud.',
  },
]

export const serviceName = ( slug: string ): string =>
  SPAM_CHECK_SERVICES.find( s => s.slug === slug )?.name ?? slug
