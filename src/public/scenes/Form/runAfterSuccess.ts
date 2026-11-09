import { REDIRECT, redirectAfterSuccess } from './redirect'

/**
 * What core hands every after-success step. `tracked` settles once the
 * conversion tracking calls have had their chance to send (bounded, never
 * rejects): a step that leaves the page waits for it first.
 */
export type AfterSuccessContext = { tracked: Promise<void> }

type AfterSuccess = ( form: unknown, action: any, ctx: AfterSuccessContext ) => boolean
type Plugins = { getPlugin: ( name: string ) => { afterSuccess?: AfterSuccess } | null | undefined }

const NOTHING_TO_WAIT_FOR: AfterSuccessContext = { tracked: Promise.resolve() }

// Components whose after-success step core runs itself; every other
// component's comes from its add-on.
const CORE: Record<string, AfterSuccess> = {
  [ REDIRECT ]: redirectAfterSuccess,
}

/**
 * Runs the after-success step of each action that applies to this
 * submission (active, not hidden by an add-on's rules when it was sent), in
 * the order of the form's Actions list, and stops at the first one that
 * handles the success itself (returns true, e.g. a Redirect). So with
 * several Redirects the visitor goes to exactly one page: the first that
 * applies. Returns whether one did.
 */
export function runAfterSuccess( form: any, plugins: Plugins, hidden: ReadonlySet<string> = new Set(), ctx: AfterSuccessContext = NOTHING_TO_WAIT_FOR ): boolean {
  return ( form?.actions ?? [] )
    .filter( ( a: any ) => a.active && ! hidden.has( a.id ) )
    .some( ( a: any ) => ( CORE[ a.component ] ?? plugins.getPlugin( a.component )?.afterSuccess )?.( form, a, ctx ) === true )
}
