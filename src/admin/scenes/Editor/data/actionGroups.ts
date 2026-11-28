import type { CoreTileSpec } from './addonPalette'

/** A kind of action, with the core actions of that kind (the list's tiles, in order). */
export interface ActionGroup {
  title: string
  /** The add-on list section that feeds this group, if any. */
  section: string | null
  core: CoreTileSpec[]
}

/* Core tiles of the Actions list's "spam protection" section. */
export const SPAM_CORE: CoreTileSpec[] = [ { name: 'SpamCheck', label: 'Spam check' } ]

/* The Confirmation email is stored as `Autoresponder`, its name as an add-on. */
export const ACTION_GROUPS: readonly ActionGroup[] = [
  { title: 'Messages', section: null, core: [ { name: 'SuccessMessage' }, { name: 'FailureMessage' }, { name: 'ProcessingMessage' } ] },
  { title: 'Email', section: 'email', core: [ { name: 'Notification' }, { name: 'Autoresponder', label: 'Confirmation' } ] },
  { title: 'Instant alerts', section: 'instant alerts', core: [ { name: 'Telegram', label: 'Telegram' }, { name: 'Slack', label: 'Slack' }, { name: 'Discord', label: 'Discord' } ] },
  // A form takes one Spam check; an add-on's tiles for the section follow.
  { title: 'Spam protection', section: 'spam protection', core: SPAM_CORE },
  { title: 'Integrations', section: 'integrations', core: [] },
  { title: 'Other', section: 'other', core: [ { name: 'Redirect', twinSize: true } ] },
]

/** The core tiles of the list section `section` (e.g. 'email'). */
export const coreTilesOf = ( section: string ): CoreTileSpec[] =>
  ACTION_GROUPS.find( g => g.section === section )?.core ?? []

/**
 * A form's actions under the same headings as the list of actions to add, in
 * form order within a group. Add-on actions go where their list section says
 * (`addonSectionOf`); an add-on section core doesn't know follows Other;
 * anything else is Other. Empty groups are left out.
 */
export function groupActions<A extends { component: string }> (
  actions: A[],
  addonSectionOf: ( component: string ) => string | null,
): { title: string, actions: A[] }[] {
  const groups = new Map<string, A[]>( ACTION_GROUPS.map( g => [ g.title, [] ] ) )

  for ( const action of actions ) {
    const core = ACTION_GROUPS.find( g => g.core.some( t => t.name === action.component ) )
    const section = core ? null : addonSectionOf( action.component )
    const known = section ? ACTION_GROUPS.find( g => g.section === section.toLowerCase() ) : undefined
    const title = core?.title ?? known?.title ?? section ?? 'Other'
    groups.set( title, [ ...( groups.get( title ) ?? [] ), action ] )
  }

  return [ ...groups ].filter( ( [ , list ] ) => list.length > 0 ).map( ( [ title, list ] ) => ( { title, actions: list } ) )
}
