import React, { useCallback, useState } from 'react'
import { useDispatch } from 'react-redux'
import uuid4 from 'uuid4'

import { getIcon } from '@epicformbuilder/admin/editor/components/icons'
import { getDefaults } from '@epicformbuilder/admin/editor/components/defaults'
import AddonTeaserTile from '@epicformbuilder/admin/editor/components/AddonTeaserTile'
import AddonTeaserNote from '@epicformbuilder/admin/editor/components/AddonTeaserTile/Note'

import { maxPerForm } from '../../../../data/limits'
import { filterSections } from '../../../../data/paletteSearch'
import { addComponentAction } from '../../../../data/steps'
import { addonCatalog, CatalogEntry } from '../../../../data/addonCatalog'
import { buildPaletteSections, interleaveWithCore, CoreTileSpec, PaletteTile } from '../../../../data/addonPalette'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import useStep from '@epicformbuilder/admin/hooks/Step'
import usePackageWatch from '@epicformbuilder/admin/hooks/PackageWatch'
import useAddonTeaserNote from '@epicformbuilder/admin/hooks/AddonTeaserNote'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'

// Core "Basic Fields" tiles, as an ordered list rather than one-by-one JSX,
// so add-on teasers with an `after` hint (e.g. Signature, right after
// Paragraph, matching the old pre-extraction palette) can be interleaved
// without special-casing the markup.
const BASIC_FIELDS: CoreTileSpec[] = [
  { name: 'Text' },
  { name: 'Email' },
  { name: 'Phone' },
  { name: 'Paragraph' },
  { name: 'Checkbox' },
  { name: 'Radio' },
  { name: 'Select' },
  { name: 'Date' },
  { name: 'Time' },
  // Consent is stored as the `Confirm` component (its name before 1.2.0).
  { name: 'Confirm', label: 'Consent' },
  { name: 'Submit', label: 'Submit Button' },
]

// Core "layout" tiles; add-on layout tiles (e.g. Steps) follow them.
const LAYOUT_FIELDS: CoreTileSpec[] = [
  { name: 'Title' },
  { name: 'Subtitle' },
  { name: 'Blank' },
  { name: 'FreeText', label: 'Free Text' },
]

// Core "address" tiles.
const ADDRESS_FIELDS: CoreTileSpec[] = [
  { name: 'FullName', label: 'Full Name' },
  { name: 'FirstName', label: 'First Name' },
  { name: 'LastName', label: 'Last Name' },
  { name: 'Address1', label: 'Address 1' },
  { name: 'Address2', label: 'Address 2' },
  { name: 'Country' },
  { name: 'State', label: 'State/Region' },
  { name: 'City' },
  { name: 'PostCode', label: 'Zip/Post Code' },
]

// Core "Files Upload" tiles; add-on upload tiles join them.
const FILE_FIELDS: CoreTileSpec[] = [
  { name: 'File', label: 'File Upload' },
]

function Button( componentAmounts: Record<string, number> ) {
  const { step } = useStep()
  const dispatch = useDispatch()
  const { sidebar, editField } = useSidebar()
  // A new field goes after the selected field (see insertLayout) and becomes the selection.
  const afterId = sidebar.settings.fields && '' !== sidebar.settings.id ? sidebar.settings.id : null

  const handleAddField = useCallback(
      ( component: string ) => {
        const defaults = getDefaults( component )
        const id = uuid4()
        dispatch( addComponentAction( step, id, component, PluginsLoader.getEditorPart( component ), defaults, afterId ) )
        editField( id )
      },
      [step, dispatch, afterId, editField]
  )

  return ({ name, label = '', twinSize = false }: { name: string, label?: string, twinSize?: boolean }) => {
    const registeredPart = PluginsLoader.getEditorPart( name )

    const max = maxPerForm( name )
    let exceeded = ( componentAmounts[name] ?? 0 ) >= max

    // At most one component per exclusive group (e.g. one payment gateway) per form.
    const exclusiveGroup = registeredPart?.exclusiveGroup
    exceeded ||= !! exclusiveGroup && Object.keys( componentAmounts ).some(
      c => c !== name && ( componentAmounts[c] ?? 0 ) > 0 && PluginsLoader.getEditorPart( c )?.exclusiveGroup === exclusiveGroup
    )

    function classNameFor( twinSize: boolean, exceeded: boolean ) {
      return 'components-panel__item'
        + ( twinSize ? ` components-panel__item_half` : '' )
        + ( exceeded ? ' inactive' : '' )
    }

    // An add-on's own icon (if it registered one) wins over core's bundled
    // catalog icon for its real tile; core components (no registered part)
    // keep resolving through getIcon() exactly as before.
    const Icon = registeredPart?.icon ?? getIcon( name )

    return (
      <div className={ classNameFor( twinSize, exceeded ) }
           onClick={ () => ! exceeded && handleAddField( name ) }>
        <div className="components-panel__item-icon"><Icon/></div>
        <div className="components-panel__item-text">{ label || name }</div>
      </div>
    )
  }
}

/** Renders one core or add-on/teaser tile (see `interleaveWithCore`). */
function TileView( { item, Field, openTeaser, toggle }: {
  item: CoreTileSpec | PaletteTile
  Field: ReturnType<typeof Button>
  openTeaser: string | null
  toggle: ( name: string ) => void
} ) {
  if ( 'kind' in item && 'teaser' === item.kind ) {
    return (
      <AddonTeaserTile
        key={ item.name }
        entry={ item.entry! }
        twinSize={ item.twinSize }
        isOpen={ openTeaser === item.name }
        onToggle={ () => toggle( item.name ) }
      />
    )
  }
  const twinSize = 'kind' in item ? item.twinSize : undefined
  return <Field key={ item.name } name={ item.name } label={ item.label } twinSize={ twinSize }/>
}

type OpenEntry = { title: string, entry: CatalogEntry } | null

export default function AvailableFieldsList() {
  const { fields } = usePackageWatch()
  const [ query, setQuery ] = useState( '' )
  const { openTeaser, toggle } = useAddonTeaserNote()

  const Field = Button( fields )

  const activePluginSlugs = Object.keys( ( window as any ).__EPICFORMBUILDER__?.__PLUGINS__ ?? {} )
  const sections = buildPaletteSections( 'fields', PluginsLoader.editorParts(), addonCatalog, activePluginSlugs )
  const byTitle = Object.fromEntries( sections.map( s => [ s.title, s.tiles ] ) )
  const knownTitles = new Set( [ 'layout', 'Basic Fields', 'Files Upload', 'E-commerce product cards', 'payment gateways' ] )
  const extraSections = sections.filter( s => ! knownTitles.has( s.title ) )

  // The catalog entry backing the currently open teaser's note, and which
  // section title it belongs to — a teaser's `entry.section` says where.
  const openCatalogEntry = openTeaser ? addonCatalog.find( e => e.component === openTeaser ) ?? null : null
  const openEntry: OpenEntry = openCatalogEntry ? { title: openCatalogEntry.section, entry: openCatalogEntry } : null

  // Every section of the list, core tiles and add-on/teaser tiles alike, so the search covers them all.
  const all: { title: string, tiles: Array<CoreTileSpec | PaletteTile> }[] = [
    { title: 'layout', tiles: [ ...LAYOUT_FIELDS, ...( byTitle['layout'] ?? [] ) ] },
    { title: 'Basic Fields', tiles: interleaveWithCore( BASIC_FIELDS, byTitle['Basic Fields'] ?? [] ) },
    { title: 'Files Upload', tiles: interleaveWithCore( FILE_FIELDS, byTitle['Files Upload'] ?? [] ) },
    { title: 'address', tiles: ADDRESS_FIELDS },
    { title: 'E-commerce product cards', tiles: byTitle['E-commerce product cards'] ?? [] },
    { title: 'payment gateways', tiles: byTitle['payment gateways'] ?? [] },
    ...extraSections,
  ]
  const shown = filterSections( all, query )

  return (
      <div className="components-panel-content">
        <div className="components-panel__section">
          <div className="components-panel__title">
            Fields
          </div>
          <input
            type="search"
            className="components-panel__search"
            placeholder="Search fields…"
            aria-label="Search fields"
            value={ query }
            onChange={ e => setQuery( e.target.value ) }
          />
        </div>
        { 0 === shown.length && <div className="components-panel__empty">No fields match</div> }
        { shown.map( section => (
          <div key={ section.title } className="components-panel__section">
            <div className="components-panel__section-title">{ section.title }</div>
            <div className="components-panel__item-box">
              { section.tiles.map( item =>
                <TileView key={ item.name } item={ item } Field={ Field } openTeaser={ openTeaser } toggle={ toggle }/>
              ) }
            </div>
            { section.title === openEntry?.title && <AddonTeaserNote entry={ openEntry.entry }/> }
          </div>
        ) ) }
      </div>
  )
}
