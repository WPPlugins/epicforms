import {
  type CheckResult,
  type Service,
  type ServiceApi,
  type SpamCheckAction,
  LOAD_TIMEOUT_MS,
  TOKEN_MAX_AGE_MS,
  loadService,
  runHidden,
} from './providers'

/*
 * One form's Spam check: the service's script starts loading when the form
 * shows, the check starts hidden on the visitor's first interaction with the
 * form (so Submit rarely waits), and Submit uses that result or, when there
 * is none still good, runs the check itself.
 *
 * Nobody is ever refused or asked to do anything. Within the limit, counted
 * from Submit:
 * - a script that never loads (blocked, offline) gives null: nothing is
 *   recorded, and the server files the entry in Spam as `captcha_missing`;
 * - a service that loaded but didn't answer in time gives "unsure", as when
 *   it wants a challenge: Spam as `captcha_unsure`.
 */

export interface SpamCheck {
  readonly action: SpamCheckAction
  readonly service: Service
  readonly siteKey: string
  /** Starts loading the service, rendering later into `host` (off screen). Once. */
  prepare ( host: HTMLElement ): void
  /** Starts the check ahead of Submit, unless one is running or a result is still good. */
  warm (): void
  /** The result for one submission: the early one if still good, else a new check. Never rejects. */
  check (): Promise<CheckResult>
}

export interface SpamCheckDeps {
  load: ( service: Service ) => Promise<ServiceApi>
  run: ( service: Service, api: ServiceApi, host: HTMLElement, siteKey: string ) => Promise<CheckResult>
  timeoutMs: number
  now?: () => number
}

const defaultDeps: SpamCheckDeps = { load: loadService, run: runHidden, timeoutMs: LOAD_TIMEOUT_MS }

const TIMED_OUT = Symbol( 'timed out' )

/** One run of the service: started early or at Submit. */
interface Attempt {
  startedAt: number
  loaded: boolean
  settled: boolean
  value: CheckResult
  result: Promise<CheckResult>
}

export function createSpamCheck ( action: SpamCheckAction, deps: SpamCheckDeps = defaultDeps ): SpamCheck {
  const service = action.service as Service
  const siteKey = ( action.siteKey ?? '' ).trim()
  const now = deps.now ?? ( () => Date.now() )
  const maxAge = TOKEN_MAX_AGE_MS[ service ] ?? 100000

  let host: HTMLElement | null = null
  let loading: Promise<ServiceApi> | null = null
  let attempt: Attempt | null = null

  const load = (): Promise<ServiceApi> => {
    if ( ! loading ) {
      loading = deps.load( service )
      loading.catch( () => { loading = null } )
    }
    return loading
  }

  /** Off screen, never `display: none`, which stops services rendering. */
  const ensureHost = (): HTMLElement => {
    if ( ! host ) {
      host = document.createElement( 'div' )
      host.className = 'epicforms-spam-check-host'
      document.body.appendChild( host )
    }
    return host
  }

  const start = (): Attempt => {
    const a: Attempt = { startedAt: now(), loaded: false, settled: false, value: null, result: Promise.resolve( null ) }
    a.result = load()
      .then( api => { a.loaded = true; return deps.run( service, api, ensureHost(), siteKey ) } )
      .catch( () => null )
      .then( value => { a.settled = true; a.value = value ?? null; return a.value } )
    return a
  }

  const old = ( a: Attempt ) => now() - a.startedAt > maxAge

  /** Still worth waiting for, or using: running and not hung, or a result that hasn't expired. */
  const good = ( a: Attempt | null ): a is Attempt => {
    if ( ! a ) return false
    if ( ! a.settled ) return ! old( a )
    if ( null === a.value ) return false
    return 'unsure' in a.value || ! old( a )
  }

  return {
    action,
    service,
    siteKey,

    prepare ( el ) {
      if ( host ) return
      host = el
      void load().catch( () => {} )
    },

    warm () {
      if ( good( attempt ) ) return
      attempt = start()
    },

    async check () {
      // An early "unsure" isn't repeated while the visitor types, but Submit
      // asks again: a puzzle the service wanted is closed before it shows.
      const unsure = !! attempt?.settled && null !== attempt.value && 'unsure' in attempt.value
      const a = good( attempt ) && ! unsure ? attempt as Attempt : start()
      // A token is good for one entry only.
      attempt = null

      let timer: ReturnType<typeof setTimeout> | undefined
      const deadline = new Promise<typeof TIMED_OUT>( resolve => { timer = setTimeout( () => resolve( TIMED_OUT ), deps.timeoutMs ) } )

      try {
        const result = await Promise.race( [ a.result, deadline ] )
        if ( TIMED_OUT !== result ) return result
        return a.loaded ? { unsure: true } : null
      } finally {
        clearTimeout( timer )
      }
    },
  }
}
