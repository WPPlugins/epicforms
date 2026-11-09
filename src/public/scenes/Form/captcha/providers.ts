/* The three captcha providers core supports, and how each one's script is
   loaded. A script is requested only for a form whose captcha core checks
   (see coreCaptcha), and once per page whatever the number of forms. */

export const CAPTCHA_COMPONENTS = [ 'Turnstile', 'HCaptcha', 'ReCaptchaV3' ] as const

export type CaptchaComponent = typeof CAPTCHA_COMPONENTS[ number ]

/** A captcha action as the public form JSON carries it. */
export interface CaptchaAction {
  id: string
  component: string
  active?: boolean
  siteKey?: string
  /** Set by the server on the one captcha core checks for this form. */
  verifiedByCore?: boolean
}

export interface WidgetCallbacks {
  callback: ( token: string ) => void
  error: () => void
  expired: () => void
}

/** What core needs from a provider's browser API. */
export interface InteractiveApi {
  render: ( el: HTMLElement, siteKey: string, on: WidgetCallbacks ) => unknown
  reset: ( id: unknown ) => void
}

export interface InvisibleApi {
  execute: ( siteKey: string ) => Promise<string>
}

/** How long a provider's script, or reCAPTCHA's answer, may take. */
export const LOAD_TIMEOUT_MS = 10000

/**
 * The captcha core checks on this form: the action the server marked
 * `verifiedByCore` (the server picks the one it will check, so browser and
 * server always agree). Null for an unprotected form.
 */
export function coreCaptcha ( form: { actions?: CaptchaAction[] } ): CaptchaAction | null {
  return ( form?.actions ?? [] ).find( a =>
    true === a?.verifiedByCore
    && false !== a.active
    && ( CAPTCHA_COMPONENTS as readonly string[] ).includes( a.component )
    && 'string' === typeof a.siteKey
    && '' !== a.siteKey.trim()
  ) ?? null
}

export const isInteractive = ( component: string ): boolean => 'ReCaptchaV3' !== component

export function withTimeout<T> ( promise: Promise<T>, ms: number, what: string ): Promise<T> {
  return new Promise<T>( ( resolve, reject ) => {
    const timer = setTimeout( () => reject( new Error( `${ what } timed out` ) ), ms )
    promise.then(
      value => { clearTimeout( timer ); resolve( value ) },
      error => { clearTimeout( timer ); reject( error ) },
    )
  } )
}

const loading = new Map<string, Promise<unknown>>()

/**
 * Injects a provider's script once per page. `onload` names the global
 * callback the provider calls once its API is ready. A failed or timed-out
 * load is forgotten, so a later form (or page view) retries.
 */
function inject<T> ( key: string, src: string, ready: ( resolve: ( api: T ) => void, reject: ( e: Error ) => void ) => void ): Promise<T> {
  const known = loading.get( key )
  if ( known ) return known as Promise<T>

  const promise = withTimeout( new Promise<T>( ( resolve, reject ) => {
    ready( resolve, reject )
    const script = document.createElement( 'script' )
    script.src = src
    script.async = true
    script.onerror = () => reject( new Error( `${ key } could not be loaded` ) )
    document.head.appendChild( script )
  } ), LOAD_TIMEOUT_MS, `${ key } script` )

  loading.set( key, promise )
  promise.catch( () => loading.delete( key ) )

  return promise
}

/* Providers call this global once their API is ready (`onload=` in the script URL). */
function onloadCallback ( name: string, done: () => void ): void {
  ( window as any )[ name ] = () => done()
}

/** Loads a provider's API. */
export function loadProvider ( component: string, siteKey: string ): Promise<InteractiveApi | InvisibleApi> {
  switch ( component ) {
    case 'Turnstile':
      return inject<InteractiveApi>(
        'turnstile',
        'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=epicformsTurnstileReady',
        ( resolve, reject ) => onloadCallback( 'epicformsTurnstileReady', () => {
          const api = ( window as any ).turnstile
          if ( ! api ) return reject( new Error( 'Turnstile did not load' ) )
          resolve( {
            render: ( el, key, on ) => api.render( el, {
              sitekey: key,
              callback: on.callback,
              'error-callback': () => { on.error(); return true },
              'expired-callback': on.expired,
              'timeout-callback': on.expired,
            } ),
            reset: id => api.reset( id ),
          } )
        } ),
      )
    case 'HCaptcha':
      return inject<InteractiveApi>(
        'hcaptcha',
        'https://js.hcaptcha.com/1/api.js?render=explicit&onload=epicformsHcaptchaReady',
        ( resolve, reject ) => onloadCallback( 'epicformsHcaptchaReady', () => {
          const api = ( window as any ).hcaptcha
          if ( ! api ) return reject( new Error( 'hCaptcha did not load' ) )
          resolve( {
            render: ( el, key, on ) => api.render( el, {
              sitekey: key,
              callback: on.callback,
              'error-callback': on.error,
              'expired-callback': on.expired,
              'chalexpired-callback': on.expired,
            } ),
            reset: id => api.reset( id ),
          } )
        } ),
      )
    case 'ReCaptchaV3':
      // One page is expected to use one reCAPTCHA site key: the script is
      // loaded once, for the first key asked for.
      return inject<InvisibleApi>(
        'recaptcha',
        `https://www.google.com/recaptcha/api.js?render=${ encodeURIComponent( siteKey ) }&onload=epicformsRecaptchaReady`,
        ( resolve, reject ) => onloadCallback( 'epicformsRecaptchaReady', () => {
          const api = ( window as any ).grecaptcha
          if ( ! api ) return reject( new Error( 'reCAPTCHA did not load' ) )
          api.ready( () => resolve( {
            execute: key => Promise.resolve( api.execute( key, { action: 'submit' } ) ),
          } ) )
        } ),
      )
    default:
      return Promise.reject( new Error( `Unknown captcha ${ component }` ) )
  }
}

/** Forgets loaded scripts. Tests only. */
export function forgetLoadedProviders (): void {
  loading.clear()
}
