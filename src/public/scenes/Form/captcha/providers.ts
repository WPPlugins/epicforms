/* The spam check services core supports, how each one's script is found or
   loaded, and how each runs hidden at Submit. The site uses one service, with
   the site's own keys (Settings → Spam protection); the public form learns it
   from the Spam check action the server marked `verifiedByCore`.

   Visitors never see a widget or a challenge: when a service wants to show
   one, the check stops and reports "unsure", and the server files the entry
   in Spam. Pages often carry another plugin's copy of the same service, so a
   loaded script is reused rather than loaded twice, and every call names our
   own widget or client. */

export type Service = 'turnstile' | 'hcaptcha' | 'recaptcha'

/** A token for the server to check, "unsure" (the service wanted a challenge), or null: the check couldn't run. */
export type CheckResult = { token: string } | { unsure: true } | null

/** The Spam check action as the public form JSON carries it. */
export interface SpamCheckAction {
  id: string
  component: 'SpamCheck' | string
  active?: boolean
  service: Service | string
  siteKey: string
  /** Shown while the check runs. */
  message?: string
  /** Set by the server on the Spam check it verifies. */
  verifiedByCore?: boolean
}

/** A service's browser API (window.turnstile, window.hcaptcha, Google's grecaptcha). */
export type ServiceApi = any

export const SERVICES: readonly Service[] = [ 'turnstile', 'hcaptcha', 'recaptcha' ]

/** How long a service's script may take to load. */
export const LOAD_TIMEOUT_MS = 10000

/**
 * How long a token from an early check is kept for Submit: a little under
 * what each service accepts (Turnstile 300 s, hCaptcha and reCAPTCHA 120 s),
 * leaving time for the entry to reach the server.
 */
export const TOKEN_MAX_AGE_MS: Record<Service, number> = {
  turnstile: 270000,
  hcaptcha: 100000,
  recaptcha: 100000,
}

const POLL_MS = 100

/**
 * The Spam check core runs on this form: the action the server marked
 * `verifiedByCore`, active, with a known service and a site key. Null for an
 * unprotected form.
 */
export function coreSpamCheck ( form: { actions?: any[] } ): SpamCheckAction | null {
  return ( form?.actions ?? [] ).find( a =>
    true === a?.verifiedByCore
    && 'SpamCheck' === a.component
    && false !== a.active
    && ( SERVICES as readonly string[] ).includes( a.service )
    && 'string' === typeof a.siteKey
    && '' !== a.siteKey.trim()
  ) ?? null
}

export function withTimeout<T> ( promise: Promise<T>, ms: number, what: string ): Promise<T> {
  return new Promise<T>( ( resolve, reject ) => {
    const timer = setTimeout( () => reject( new Error( `${ what } timed out` ) ), ms )
    promise.then(
      value => { clearTimeout( timer ); resolve( value ) },
      error => { clearTimeout( timer ); reject( error ) },
    )
  } )
}

/**
 * Whether `g` is Google's reCAPTCHA, not hCaptcha's compatibility shim
 * (hCaptcha loaded with `recaptchacompat` on defines `window.grecaptcha` as
 * its own API object, with hCaptcha-only methods).
 */
export function isGoogleRecaptcha ( g: unknown, win: Window = window ): boolean {
  const api = g as any
  if ( ! api || 'function' !== typeof api.render || 'function' !== typeof api.execute ) return false
  if ( api === ( win as any ).hcaptcha ) return false
  return 'function' !== typeof api.getRespKey && 'function' !== typeof api.setData
}

const SCRIPT: Record<Service, { src: string, onload: string, match: RegExp }> = {
  turnstile: {
    src: 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=epicformsTurnstileReady',
    onload: 'epicformsTurnstileReady',
    match: /challenges\.cloudflare\.com\/turnstile\/v0\/api\.js/,
  },
  hcaptcha: {
    // Compat off: never define window.grecaptcha for others to trip over.
    src: 'https://js.hcaptcha.com/1/api.js?render=explicit&recaptchacompat=off&onload=epicformsHcaptchaReady',
    onload: 'epicformsHcaptchaReady',
    match: /hcaptcha\.com\/1\/api\.js/,
  },
  recaptcha: {
    src: 'https://www.google.com/recaptcha/api.js?render=explicit&onload=epicformsRecaptchaReady',
    onload: 'epicformsRecaptchaReady',
    match: /(google\.com|recaptcha\.net)\/recaptcha\/api\.js/,
  },
}

/** The service's ready API on the page, if any. */
function ready ( service: Service, win: Window ): ServiceApi | null {
  const w = win as any
  if ( 'turnstile' === service ) return w.turnstile && 'function' === typeof w.turnstile.render ? w.turnstile : null
  if ( 'hcaptcha' === service ) return w.hcaptcha && 'function' === typeof w.hcaptcha.render ? w.hcaptcha : null
  return isGoogleRecaptcha( w.grecaptcha, win ) ? w.grecaptcha : null
}

/** Google's API calls back once it can render; the others are usable once defined. */
function whenUsable ( service: Service, api: ServiceApi ): Promise<ServiceApi> {
  if ( 'recaptcha' !== service || 'function' !== typeof api.ready ) return Promise.resolve( api )
  return new Promise( resolve => api.ready( () => resolve( api ) ) )
}

const loading = new Map<Service, Promise<ServiceApi>>()

/**
 * The service's browser API: a copy already on the page (another plugin's
 * included), a script tag still loading, or our own script, injected once
 * per page in explicit mode. Waits for the HTML to finish parsing first, so a
 * plugin's script tag later in the page is reused, not loaded twice.
 * Rejects after LOAD_TIMEOUT_MS, and at once when `window.grecaptcha` is
 * hCaptcha's shim: injecting Google's script would take the global from the
 * plugin that owns it. A failure is forgotten, so a later form retries.
 */
export function loadService ( service: Service, doc: Document = document, win: Window = window ): Promise<ServiceApi> {
  const known = loading.get( service )
  if ( known ) return known

  const promise = withTimeout( new Promise<ServiceApi>( ( resolve, reject ) => {
    const start = () => {
      const existing = ready( service, win )
      if ( existing ) return void whenUsable( service, existing ).then( resolve )

      if ( 'recaptcha' === service && ( win as any ).grecaptcha ) {
        return reject( new Error( 'window.grecaptcha belongs to another script' ) )
      }

      const script = SCRIPT[ service ]
      let found = false
      const done = ( api: ServiceApi ) => {
        if ( found ) return
        found = true
        clearInterval( poll )
        whenUsable( service, api ).then( resolve )
      }
      const check = () => { const api = ready( service, win ); if ( api ) done( api ) }
      const poll = setInterval( check, POLL_MS )

      // Our onload name: captures the API at the moment it is defined (an
      // hCaptcha shim may take window.grecaptcha afterwards).
      ;( win as any )[ script.onload ] = check

      const tag = [ ...doc.querySelectorAll( 'script[src]' ) ].find( s => script.match.test( ( s as HTMLScriptElement ).src ) ) as HTMLScriptElement | undefined

      if ( tag ) {
        tag.addEventListener( 'load', check )
        return
      }

      const ours = doc.createElement( 'script' )
      ours.src = script.src
      ours.async = true
      ours.onerror = () => { clearInterval( poll ); reject( new Error( `${ service } could not be loaded` ) ) }
      doc.head.appendChild( ours )
    }

    if ( 'loading' === doc.readyState ) doc.addEventListener( 'DOMContentLoaded', start, { once: true } )
    else start()
  } ), LOAD_TIMEOUT_MS, `${ service } script` )

  loading.set( service, promise )
  promise.catch( () => loading.delete( service ) )

  return promise
}

/** One reCAPTCHA client per form host. */
const recaptchaClients = new WeakMap<HTMLElement, unknown>()

/**
 * Runs the service hidden in `host` (off screen, never `display: none`) with
 * our site key and our own widget or client id.
 */
export function runHidden ( service: Service, api: ServiceApi, host: HTMLElement, siteKey: string ): Promise<CheckResult> {
  if ( 'turnstile' === service ) {
    return new Promise( resolve => {
      let id: unknown = null
      let settled = false
      const finish = ( result: CheckResult ) => {
        if ( settled ) return
        settled = true
        // Our widget only; removing it stops a challenge from ever showing.
        try { if ( null !== id ) api.remove( id ) } catch { /* already gone */ }
        resolve( result )
      }

      try {
        id = api.render( host, {
          sitekey: siteKey,
          execution: 'execute',
          appearance: 'interaction-only',
          callback: ( token: string ) => finish( token ? { token } : { unsure: true } ),
          'error-callback': () => { finish( { unsure: true } ); return true },
          'timeout-callback': () => finish( { unsure: true } ),
          'expired-callback': () => finish( { unsure: true } ),
          // A key that wants a click (Managed mode): stop before it shows.
          'before-interactive-callback': () => finish( { unsure: true } ),
          'unsupported-callback': () => finish( null ),
        } )
        api.execute( id )
      } catch {
        finish( null )
      }
    } )
  }

  if ( 'hcaptcha' === service ) {
    return new Promise( resolve => {
      const box = document.createElement( 'div' )
      host.appendChild( box )
      let id: unknown = null
      let settled = false
      const finish = ( result: CheckResult ) => {
        if ( settled ) return
        settled = true
        // Close what started opening, then drop our widget and its container.
        if ( null !== id ) {
          try { api.close?.( id ) } catch { /* nothing open */ }
          try { api.reset( id ) } catch { /* already gone */ }
          try { api.remove( id ) } catch { /* already gone */ }
        }
        box.remove()
        resolve( result )
      }

      try {
        id = api.render( box, {
          sitekey: siteKey,
          size: 'invisible',
          // hCaptcha wants to show a challenge: visitors never see one.
          'open-callback': () => finish( { unsure: true } ),
          'error-callback': () => finish( { unsure: true } ),
          'chalexpired-callback': () => finish( { unsure: true } ),
          'expired-callback': () => finish( { unsure: true } ),
        } )
        Promise.resolve( api.execute( id, { async: true } ) ).then(
          ( answer: any ) => finish( answer?.response ? { token: String( answer.response ) } : { unsure: true } ),
          () => finish( { unsure: true } ),
        )
      } catch {
        finish( null )
      }
    } )
  }

  return ( async () => {
    try {
      let id = recaptchaClients.get( host )
      if ( undefined === id ) {
        const box = document.createElement( 'div' )
        host.appendChild( box )
        // Google's invisible client with our key; `isolated` keeps it apart
        // from another plugin's reCAPTCHA on the page.
        id = api.render( box, { sitekey: siteKey, size: 'invisible', badge: 'bottomright', isolated: true } )
        recaptchaClients.set( host, id )
      }
      const token = await api.execute( id, { action: 'submit' } )
      return 'string' === typeof token && '' !== token ? { token } : null
    } catch {
      return null
    }
  } )()
}

/** Forgets loaded scripts. Tests only. */
export function forgetLoadedServices (): void {
  loading.clear()
}
