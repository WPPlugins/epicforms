import { isSafeRedirect } from '../../../common/services/SafeRedirect'
import type { AfterSuccessContext } from './runAfterSuccess'

export const REDIRECT = 'Redirect'

type Action = { component?: string, url?: unknown }

/**
 * Core's Redirect after a successful submission: sends the visitor to the
 * action's URL and reports the success handled (true), so the form isn't
 * reset behind a page that is about to go away. It goes once the conversion
 * tracking calls have had their chance to send (`ctx.tracked`, under a
 * second at most), so leaving the page doesn't cut them off. An unsafe or
 * empty URL does nothing (false) and the form carries on as if there were
 * no Redirect.
 */
export function redirectAfterSuccess( _form: unknown, action: Action | undefined, ctx?: AfterSuccessContext ): boolean {
  if ( REDIRECT !== action?.component || ! isSafeRedirect( action.url ) ) return false

  const url = action.url as string
  const go = () => window.location.assign( url )

  ;( ctx?.tracked ?? Promise.resolve() ).then( go, go )

  return true
}
