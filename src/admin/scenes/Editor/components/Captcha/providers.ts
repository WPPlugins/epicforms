/* The spam protection checks (captchas) the editor offers, in the order it
   suggests them: Turnstile first. Stored component names are a data
   contract: `ReCaptchaV3` keeps the name and JSON shape it had as an Epic
   Forms Pro module, so saved forms keep their keys. A new check's
   properties are in ../defaults.json, which the server reads too. */

import componentDefaults from '../defaults.json'

export interface CaptchaProvider {
  component: string
  /** Palette tile. */
  label: string
  /** What the editor and its messages call it. */
  name: string
  /** Where the site owner gets the keys. */
  keysUrl: string
  keysWhere: string
  defaults: { properties: Record<string, unknown> }
}

export const CAPTCHA_PROVIDERS: CaptchaProvider[] = [
  {
    component: 'Turnstile',
    label: 'Turnstile',
    name: 'Cloudflare Turnstile',
    keysUrl: 'https://dash.cloudflare.com/?to=/:account/turnstile',
    keysWhere: 'Add a widget for your site under Turnstile in your Cloudflare dashboard to get them.',
    defaults: componentDefaults.Turnstile,
  },
  {
    component: 'HCaptcha',
    label: 'hCaptcha',
    name: 'hCaptcha',
    keysUrl: 'https://dashboard.hcaptcha.com/sites',
    keysWhere: 'Add your site in the hCaptcha dashboard for the site key; the secret key is in your account settings.',
    defaults: componentDefaults.HCaptcha,
  },
  {
    component: 'ReCaptchaV3',
    label: 'reCAPTCHA v3',
    name: 'reCAPTCHA v3',
    keysUrl: 'https://www.google.com/recaptcha/admin/create',
    keysWhere: 'Register your site for reCAPTCHA v3 (score based) in the Google reCAPTCHA admin console to get them.',
    defaults: componentDefaults.ReCaptchaV3,
  },
]

export const CAPTCHA_COMPONENTS: string[] = CAPTCHA_PROVIDERS.map( p => p.component )

export const captchaProvider = ( component: string ): CaptchaProvider | undefined =>
  CAPTCHA_PROVIDERS.find( p => p.component === component )
