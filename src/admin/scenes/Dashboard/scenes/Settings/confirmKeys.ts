/* The owner's own check of the keys at Save in Settings → Spam protection:
   the service runs hidden in this page with the entered site key, exactly
   as on a form, and the server checks the token with the secret. That
   proves the site key, this site's domain and the secret together. */

import {
  type CheckResult,
  type Service,
  type ServiceApi,
  loadService,
  runHidden,
} from '../../../../../public/scenes/Form/captcha/providers'

export interface ConfirmDeps {
  load: ( service: Service ) => Promise<ServiceApi>
  run: ( service: Service, api: ServiceApi, host: HTMLElement, siteKey: string ) => Promise<CheckResult>
  timeoutMs: number
}

/** Turnstile's Invisible check alone can take about 6 s. */
const defaultDeps: ConfirmDeps = { load: loadService, run: runHidden, timeoutMs: 15000 }

/**
 * A token for the entered site key, or null when the service wanted a
 * puzzle, its script didn't load here, or it didn't answer in time.
 */
export async function tokenForKeys ( service: Service, siteKey: string, deps: ConfirmDeps = defaultDeps ): Promise<string | null> {
  // Off screen, never `display: none`, which stops services rendering.
  const host = document.createElement( 'div' )
  host.setAttribute( 'aria-hidden', 'true' )
  host.style.cssText = 'position:absolute;left:-10000px;top:0;width:1px;height:1px;overflow:hidden'
  document.body.appendChild( host )

  let timer: ReturnType<typeof setTimeout> | undefined
  const deadline = new Promise<null>( resolve => { timer = setTimeout( () => resolve( null ), deps.timeoutMs ) } )

  try {
    const result = await Promise.race( [
      deps.load( service ).then( api => deps.run( service, api, host, siteKey.trim() ) ),
      deadline,
    ] )
    return result && 'token' in result && result.token ? result.token : null
  } catch {
    return null
  } finally {
    clearTimeout( timer )
    host.remove()
  }
}
