import type { AdminParts, EditorPart } from '@epicformbuilder/common/types/addon'
import type { CatalogEntry } from './addonCatalog'

export interface PaletteTile {
  name: string
  label: string
  twinSize: boolean
  kind: 'addon' | 'teaser'
  /** Only set for `kind: 'teaser'` — the catalog entry backing the note/link. */
  entry?: CatalogEntry
}

export interface PaletteSection {
  title: string
  tiles: PaletteTile[]
}

// Section display order for sections the free plugin already knows about
// (either because core renders them itself, e.g. "Basic Fields"/"email", or
// because the add-on catalog teases components there). Must match the old,
// pre-extraction palette (see `git show 31c83a2:…/AvailableFieldsList/index.tsx`
// and the Actions equivalent). Sections outside this list — i.e. an add-on
// declaring a section core has never heard of — are appended after these,
// in the order first encountered.
const KNOWN_SECTION_ORDER: Record<'fields' | 'actions', string[]> = {
  fields: [ 'Basic Fields', 'Files Upload', 'E-commerce product cards', 'payment gateways' ],
  actions: [ 'email', 'integrations', 'other' ],
}

/**
 * Builds the add-on portion of a builder palette (fields or actions):
 * greyed "teaser" tiles for inactive add-ons, real tiles for active ones
 * that registered an `EditorPart`, grouped into sections and ordered to
 * match the old, pre-extraction palette.
 *
 * Pure and side-effect free — callers pass in `PluginsLoader.editorParts()`
 * and the active plugin slugs (`Object.keys(window.__EPICFORMBUILDER__.__PLUGINS__)`).
 */
export function buildPaletteSections(
  category: 'fields' | 'actions',
  editorParts: Array<[ string, EditorPart ]>,
  catalog: CatalogEntry[],
  activePluginSlugs: string[]
): PaletteSection[] {
  const activeSet = new Set( activePluginSlugs )
  const partsByComponent = new Map( editorParts.filter( ( [ , p ] ) => category === p.category ) )

  const sectionsMap = new Map<string, PaletteTile[]>()
  const sectionOrder: string[] = []
  const placedComponents = new Set<string>()

  function ensureSection( title: string ): PaletteTile[] {
    if ( ! sectionsMap.has( title ) ) {
      sectionsMap.set( title, [] )
      sectionOrder.push( title )
    }
    return sectionsMap.get( title )!
  }

  // 1. Catalog-known components: a registered part renders as a real tile
  //    (in the section the add-on itself declares), otherwise a teaser
  //    (in the catalog's section) — unless the add-on is active but simply
  //    never registered an editor part (old-shape add-on): show nothing,
  //    don't crash.
  for ( const entry of catalog ) {
    if ( category !== entry.category ) continue
    placedComponents.add( entry.component )

    const registeredPart = partsByComponent.get( entry.component )
    if ( registeredPart ) {
      ensureSection( registeredPart.section ).push( {
        name: entry.component,
        label: registeredPart.label,
        twinSize: !! entry.twinSize,
        kind: 'addon',
      } )
    } else if ( ! activeSet.has( entry.addon ) ) {
      ensureSection( entry.section ).push( {
        name: entry.component,
        label: entry.label,
        twinSize: !! entry.twinSize,
        kind: 'teaser',
        entry,
      } )
    }
  }

  // 2. Registered parts the catalog doesn't know about (an add-on
  //    component with no teaser entry, e.g. a brand-new add-on).
  for ( const [ name, registeredPart ] of partsByComponent ) {
    if ( placedComponents.has( name ) ) continue
    ensureSection( registeredPart.section ).push( {
      name,
      label: registeredPart.label,
      twinSize: false,
      kind: 'addon',
    } )
  }

  const known = KNOWN_SECTION_ORDER[category]
  const orderedTitles = [
    ...known.filter( t => sectionsMap.has( t ) ),
    ...sectionOrder.filter( t => ! known.includes( t ) ),
  ]

  return orderedTitles.map( title => ( { title, tiles: sectionsMap.get( title )! } ) )
}

export interface CoreTileSpec {
  name: string
  label?: string
  twinSize?: boolean
}

/**
 * Interleaves add-on/teaser tiles into a section's hardcoded core tile list,
 * using each teaser's catalog `after` hint (the core tile name it should
 * render immediately after — e.g. the old, pre-extraction palette placed
 * Signature right after Paragraph). A tile with no hint, or whose hint
 * doesn't match any tile in `coreTiles`, is appended at the end, preserving
 * the order `tiles` was given in.
 */
export function interleaveWithCore(
  coreTiles: CoreTileSpec[],
  tiles: PaletteTile[]
): Array<CoreTileSpec | PaletteTile> {
  const coreNames = new Set( coreTiles.map( c => c.name ) )
  const afterMap = new Map<string, PaletteTile[]>()
  const appended: PaletteTile[] = []

  for ( const tile of tiles ) {
    const after = tile.entry?.after
    if ( after && coreNames.has( after ) ) {
      if ( ! afterMap.has( after ) ) afterMap.set( after, [] )
      afterMap.get( after )!.push( tile )
    } else {
      appended.push( tile )
    }
  }

  const result: Array<CoreTileSpec | PaletteTile> = []
  for ( const core of coreTiles ) {
    result.push( core )
    for ( const tile of afterMap.get( core.name ) ?? [] ) result.push( tile )
  }
  result.push( ...appended )
  return result
}

/**
 * Activating a teaser tile: the first add-on with an `upgrade` handler gets
 * it; otherwise (or if that handler throws) the tile's note opens as before.
 */
export function activateTeaser(
  entry: CatalogEntry,
  adminParts: AdminParts[],
  toggleNote: () => void
): void {
  const upgrade = adminParts.find( parts => 'function' === typeof parts?.upgrade )?.upgrade

  if ( ! upgrade ) {
    toggleNote()
    return
  }

  try {
    upgrade( { addon: entry.addon, label: entry.label } )
  } catch ( error ) {
    console.error( 'Epic Forms: an add-on’s upgrade handler failed.', error )
    toggleNote()
  }
}
