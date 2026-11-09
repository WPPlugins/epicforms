import {
  type CaptchaAction,
  type InteractiveApi,
  type InvisibleApi,
  LOAD_TIMEOUT_MS,
  isInteractive,
  loadProvider,
  withTimeout,
} from './providers'

/*
 * One form's captcha, from loading the provider to handing over a token.
 *
 * Nobody is ever refused here. A script that can't load (an ad blocker, a
 * network problem) or a widget that errors gives no token, and the form
 * submits anyway: the server then files the entry as `captcha_missing` in the
 * spam folder for the owner to review. The only time Submit waits is when a
 * Turnstile or hCaptcha widget has loaded and needs the visitor to do
 * something: it says "Please complete the check" and carries on by itself once
 * the check is done (or the widget fails).
 */

export type CaptchaState =
  | 'idle'      // not shown yet (an earlier step of a multi-step form)
  | 'loading'   // the provider's script is loading
  | 'ready'     // the widget is shown and has no token: it needs the visitor
  | 'solved'    // the widget has a token
  | 'error'     // the script or the widget failed: no token will come

export const WAIT_MESSAGE = 'Please complete the check'

export interface Captcha {
  readonly action: CaptchaAction
  readonly interactive: boolean
  state (): CaptchaState
  /** True while a submission is waiting for the visitor to complete the check. */
  waiting (): boolean
  /** Shows the widget in `el` (Turnstile, hCaptcha), or starts loading reCAPTCHA. Once. */
  mount ( el?: HTMLElement | null ): void
  /** The provider's token for this submission, or null when there can't be one. */
  token (): Promise<string | null>
  /** Clears the token after a submission, so the next one gets a fresh one. */
  reset (): void
  subscribe ( listener: () => void ): () => void
}

export interface CaptchaDeps {
  load: ( component: string, siteKey: string ) => Promise<InteractiveApi | InvisibleApi>
  timeoutMs: number
}

const defaultDeps: CaptchaDeps = { load: loadProvider, timeoutMs: LOAD_TIMEOUT_MS }

export function createCaptcha ( action: CaptchaAction, deps: CaptchaDeps = defaultDeps ): Captcha {
  const siteKey = ( action.siteKey ?? '' ).trim()
  const interactive = isInteractive( action.component )
  const listeners = new Set<() => void>()

  let state: CaptchaState = 'idle'
  let isWaiting = false
  let current: string | null = null
  let widget: unknown = null
  let api: InteractiveApi | null = null
  let invisible: Promise<InvisibleApi> | null = null

  const notify = () => listeners.forEach( fn => { try { fn() } catch { /* a listener's problem */ } } )
  const set = ( next: CaptchaState ) => { state = next; notify() }

  /* Resolves once the state satisfies `done`. */
  const until = ( done: ( s: CaptchaState ) => boolean ): Promise<void> => new Promise( resolve => {
    if ( done( state ) ) return resolve()
    const off = subscribe( () => { if ( done( state ) ) { off(); resolve() } } )
  } )

  function subscribe ( listener: () => void ): () => void {
    listeners.add( listener )
    return () => { listeners.delete( listener ) }
  }

  function mountInteractive ( el: HTMLElement ) {
    set( 'loading' )
    ;( deps.load( action.component, siteKey ) as Promise<InteractiveApi> )
      .then( loaded => {
        api = loaded
        widget = loaded.render( el, siteKey, {
          callback: token => { current = token || null; set( current ? 'solved' : 'ready' ) },
          // The provider may still recover and call back with a token.
          error: () => { if ( ! current ) set( 'error' ) },
          expired: () => { current = null; set( 'ready' ) },
        } )
        if ( 'loading' === state ) set( 'ready' )
      } )
      .catch( () => set( 'error' ) )
  }

  function loadInvisible (): Promise<InvisibleApi> {
    invisible ??= deps.load( action.component, siteKey ) as Promise<InvisibleApi>
    invisible.catch( () => { invisible = null } )
    return invisible
  }

  return {
    action,
    interactive,
    state: () => state,
    waiting: () => isWaiting,
    subscribe,

    mount ( el ) {
      if ( 'idle' !== state ) return
      if ( ! interactive ) {
        // Loaded up front: the provider scores the visitor's time on the page.
        set( 'loading' )
        loadInvisible().then( () => set( 'ready' ), () => set( 'error' ) )
        return
      }
      if ( el ) mountInteractive( el )
    },

    async token () {
      if ( ! interactive ) {
        try {
          const loaded = await withTimeout( loadInvisible(), deps.timeoutMs, 'reCAPTCHA' )
          const token = await withTimeout( loaded.execute( siteKey ), deps.timeoutMs, 'reCAPTCHA' )
          return 'string' === typeof token && '' !== token ? token : null
        } catch {
          return null
        }
      }

      if ( 'loading' === state ) await until( s => 'loading' !== s )
      if ( 'solved' === state && current ) return current
      if ( 'ready' !== state ) return null // never shown, or failed

      isWaiting = true
      notify()
      try {
        await until( s => 'solved' === s || 'error' === s )
      } finally {
        isWaiting = false
        notify()
      }

      return 'solved' === state ? current : null
    },

    reset () {
      if ( ! interactive || null === widget || ! api ) return
      try { api.reset( widget ) } catch { /* the widget is gone */ }
      current = null
      if ( 'error' !== state ) set( 'ready' )
    },
  }
}
