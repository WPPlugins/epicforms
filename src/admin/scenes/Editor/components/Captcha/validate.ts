import { CAPTCHA_COMPONENTS, captchaProvider } from './providers'

type Action = { component?: string, active?: boolean, siteKey?: unknown, siteSecret?: unknown, threshold?: unknown }
type Form = { actions?: Action[] }

const blank = ( value: unknown ): boolean => 'string' !== typeof value || '' === value.trim()

export const ONE_PER_FORM = 'Use one spam protection check per form: keep one of Turnstile, hCaptcha and reCAPTCHA v3, and delete the others.'

/**
 * Blocks Publish while a form has more than one captcha, or an active one
 * is missing a key: without the site key the check can't show, and without
 * the secret the server can't verify it. Pure function of the form, so every
 * captcha on it gives the same answer.
 */
export default function validate( form: Form ): string | null {
  const captchas = ( form?.actions ?? [] ).filter( a => CAPTCHA_COMPONENTS.includes( String( a?.component ) ) )

  if ( captchas.length > 1 ) return ONE_PER_FORM

  for ( const action of captchas.filter( a => a.active ) ) {
    const name = captchaProvider( String( action.component ) )?.name ?? 'Spam protection'
    if ( blank( action.siteKey ) || blank( action.siteSecret ) ) return `${ name } needs a site key and a secret key.`
    if ( 'ReCaptchaV3' === action.component ) {
      const threshold = Number( action.threshold ?? 0.5 )
      if ( ! ( threshold >= 0 && threshold <= 1 ) ) return 'reCAPTCHA v3: choose a threshold between 0.0 and 1.0.'
    }
  }

  return null
}
