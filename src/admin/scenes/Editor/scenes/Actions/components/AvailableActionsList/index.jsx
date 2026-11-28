import React, { useCallback, useState } from 'react'
import { useDispatch } from 'react-redux'
import uuid4 from 'uuid4'


import { getIcon } from '@epicformbuilder/admin/editor/components/icons'
import { getDefaults } from '@epicformbuilder/admin/editor/components/defaults'
import AddonTeaserTile from '@epicformbuilder/admin/editor/components/AddonTeaserTile'
import AddonTeaserNote from '@epicformbuilder/admin/editor/components/AddonTeaserTile/Note'

import { maxPerForm, exclusiveGroup } from '../../../../data/limits'
import { filterSections } from '../../../../data/paletteSearch'
import { coreTilesOf } from '../../../../data/actionGroups'
import { addonCatalog } from '../../../../data/addonCatalog'
import { buildPaletteSections, interleaveWithCore } from '../../../../data/addonPalette'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import usePackageWatch from '@epicformbuilder/admin/hooks/PackageWatch'
import useAddonTeaserNote from '@epicformbuilder/admin/hooks/AddonTeaserNote'
import { addAction } from '@epicformbuilder/admin/data'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'

// Core tiles per list section live in data/actionGroups.ts, shared with the Actions tab's headings.

function Button( componentAmounts ) {

  const dispatch = useDispatch()

  const { editAction } = useSidebar()

  // A new action becomes the selection, so its settings open on the right.
  const handleAddAction = useCallback(( component ) => {
      const { properties } = getDefaults( component )
      const id = uuid4()
      dispatch( addAction( id, component, properties ) )
      editAction( id )
    },
  [dispatch, editAction]
  )

  return ({ name, label, twinSize }) => {
    const registeredPart = PluginsLoader.getEditorPart( name )

    const max = maxPerForm( name )
    let exceeded = ( componentAmounts[name] ?? 0 ) >= max

    // At most one component per exclusive group per form.
    const group = exclusiveGroup( name )
    exceeded ||= !! group && Object.keys( componentAmounts ).some(
      c => c !== name && ( componentAmounts[c] ?? 0 ) > 0 && exclusiveGroup( c ) === group
    )

    function classNameFor(twinSize, exceeded) {
      return 'components-panel__item'
        + (twinSize ? ` components-panel__item_half` : ``)
        + (exceeded ? ' inactive' : '')
    }

    // An add-on's own icon (if it registered one) wins over core's bundled
    // catalog icon for its real tile; core components (no registered part)
    // keep resolving through getIcon() exactly as before.
    const Icon = registeredPart?.icon ?? getIcon( name )

    return (
      <div className={ classNameFor(twinSize, exceeded) } onClick={ () => ! exceeded && handleAddAction( name ) }>
        <div className="components-panel__item-icon">
          <Icon/>
        </div>
        <div className="components-panel__item-text">
          { label ? label : name }
        </div>
      </div>
    )
  }
}

/** Renders one core or add-on/teaser tile (see `interleaveWithCore`). */
function TileView( { item, Action, openTeaser, toggle } ) {
  if ( 'kind' in item && 'teaser' === item.kind ) {
    return (
      <AddonTeaserTile
        key={ item.name }
        entry={ item.entry }
        twinSize={ item.twinSize }
        isOpen={ openTeaser === item.name }
        onToggle={ () => toggle( item.name ) }
      />
    )
  }
  const twinSize = item.twinSize
  return <Action key={ item.name } name={ item.name } label={ item.label } twinSize={ twinSize }/>
}

export default function Components() {

  const { actions } = usePackageWatch()
  const [ query, setQuery ] = useState( '' )
  const { openTeaser, toggle } = useAddonTeaserNote()

  const Action = Button( actions )

  const activePluginSlugs = Object.keys( window.__EPICFORMBUILDER__?.__PLUGINS__ ?? {} )
  const sections = buildPaletteSections( 'actions', PluginsLoader.editorParts(), addonCatalog, activePluginSlugs )
  const byTitle = Object.fromEntries( sections.map( s => [ s.title, s.tiles ] ) )
  const knownTitles = new Set( [ 'email', 'instant alerts', 'spam protection', 'integrations', 'other' ] )
  const extraSections = sections.filter( s => ! knownTitles.has( s.title ) )

  // The catalog entry backing the currently open teaser's note, and which
  // section title it belongs to — a teaser's `entry.section` says where.
  const openCatalogEntry = openTeaser ? addonCatalog.find( e => e.component === openTeaser ) ?? null : null
  const openEntry = openCatalogEntry ? { title: openCatalogEntry.section, entry: openCatalogEntry } : null

  // Every section of the list, core tiles and add-on/teaser tiles alike, so the search covers them all.
  const all = [
    { title: 'email', tiles: interleaveWithCore( coreTilesOf( 'email' ), byTitle.email ?? [] ) },
    { title: 'instant alerts', tiles: interleaveWithCore( coreTilesOf( 'instant alerts' ), byTitle[ 'instant alerts' ] ?? [] ) },
    { title: 'spam protection', tiles: interleaveWithCore( coreTilesOf( 'spam protection' ), byTitle[ 'spam protection' ] ?? [] ) },
    { title: 'integrations', tiles: byTitle.integrations ?? [] },
    { title: 'other', tiles: interleaveWithCore( coreTilesOf( 'other' ), byTitle.other ?? [] ) },
    ...extraSections,
  ]
  const shown = filterSections( all, query )

  return (
    <div className="components-panel-content">
      <div className="components-panel__section">
        <div className="components-panel__title">
          Actions
        </div>
        <input
          type="search"
          className="components-panel__search"
          placeholder="Search actions…"
          aria-label="Search actions"
          value={ query }
          onChange={ e => setQuery( e.target.value ) }
        />
      </div>
      { 0 === shown.length && <div className="components-panel__empty">No actions match</div> }
      { shown.map( section => (
        <div key={ section.title } className="components-panel__section">
          <div className="components-panel__section-title">{ section.title }</div>
          <div className="components-panel__item-box">
            { section.tiles.map( item =>
              <TileView key={ item.name } item={ item } Action={ Action } openTeaser={ openTeaser } toggle={ toggle }/>
            ) }
          </div>
          { section.title === openEntry?.title && <AddonTeaserNote entry={ openEntry.entry }/> }
        </div>
      ) ) }
    </div>
  )
}
