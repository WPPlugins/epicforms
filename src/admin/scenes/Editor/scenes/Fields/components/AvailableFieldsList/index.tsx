import React, { useCallback } from 'react'
import { useDispatch } from 'react-redux'
import uuid4 from 'uuid4'

import CloseSVG from '@epicformbuilder/admin/images/close.svg?react'

import { getIcon } from '@epicformbuilder/admin/editor/components/icons'
import { getDefaults } from '@epicformbuilder/admin/editor/components/defaults'
import AddonTeaserTile from '@epicformbuilder/admin/editor/components/AddonTeaserTile'
import AddonTeaserNote from '@epicformbuilder/admin/editor/components/AddonTeaserTile/Note'

import { maxPerForm } from '../../../../data/limits'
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

// Core "Files Upload" tiles; add-on upload tiles join them.
const FILE_FIELDS: CoreTileSpec[] = [
  { name: 'File', label: 'File Upload' },
]

function Button( componentAmounts: Record<string, number> ) {
  const { step } = useStep()
  const dispatch = useDispatch()

  const handleAddField = useCallback(
      ( component: string ) => {
        const defaults = getDefaults( component )
        dispatch( addComponentAction( step, uuid4(), component, PluginsLoader.getEditorPart( component ), defaults ) )
      },
      [step, dispatch]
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

/** A whole section built only from add-on/teaser tiles (core has no hardcoded tiles for it). Hidden when empty. */
function AddonSection( { title, tiles, Field, openTeaser, toggle, openEntry }: {
  title: string
  tiles: PaletteTile[]
  Field: ReturnType<typeof Button>
  openTeaser: string | null
  toggle: ( name: string ) => void
  openEntry: OpenEntry
} ) {
  if ( 0 === tiles.length ) return null

  return (
    <div className="components-panel__section">
      <div className="components-panel__section-title">{ title }</div>
      <div className="components-panel__item-box">
        { tiles.map( tile => <TileView key={ tile.name } item={ tile } Field={ Field } openTeaser={ openTeaser } toggle={ toggle }/> ) }
      </div>
      { openEntry?.title === title && <AddonTeaserNote entry={ openEntry.entry }/> }
    </div>
  )
}

export default function AvailableActionsList() {
  const { fields } = usePackageWatch()
  const { close: closeSidebar } = useSidebar()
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

  return (
      <div className="components-panel-content">
        <div className="components-panel__section components-panel__section_flex">
          <div className="flex">
          <span className="btn btn__close-panel" onClick={e => closeSidebar()}>
            <CloseSVG/>
          </span>
            <div className="components-panel__title">
              Form Components
            </div>
          </div>
        </div>
        <div className="components-panel__section">
          <div className="components-panel__section-title">
            layout
          </div>
          <div className="components-panel__item-box">
            <Field name="Title"/>
            <Field name="Subtitle"/>
            <Field name="Blank"/>
            <Field name="FreeText" label="Free Text"/>
            { ( byTitle['layout'] ?? [] ).map( item =>
              <TileView key={ item.name } item={ item } Field={ Field } openTeaser={ openTeaser } toggle={ toggle }/>
            ) }
          </div>
          { 'layout' === openEntry?.title && <AddonTeaserNote entry={ openEntry.entry }/> }
        </div>
        <div className="components-panel__section">
          <div className="components-panel__section-title">
            Basic Fields
          </div>
          <div className="components-panel__item-box">
            { interleaveWithCore( BASIC_FIELDS, byTitle['Basic Fields'] ?? [] ).map( item =>
              <TileView key={ item.name } item={ item } Field={ Field } openTeaser={ openTeaser } toggle={ toggle }/>
            ) }
          </div>
          { 'Basic Fields' === openEntry?.title && <AddonTeaserNote entry={ openEntry.entry }/> }
        </div>
        <div className="components-panel__section">
          <div className="components-panel__section-title">
            Files Upload
          </div>
          <div className="components-panel__item-box">
            { interleaveWithCore( FILE_FIELDS, byTitle['Files Upload'] ?? [] ).map( item =>
              <TileView key={ item.name } item={ item } Field={ Field } openTeaser={ openTeaser } toggle={ toggle }/>
            ) }
          </div>
          { 'Files Upload' === openEntry?.title && <AddonTeaserNote entry={ openEntry.entry }/> }
        </div>
        <div className="components-panel__section">
          <div className="components-panel__section-title">
            address
          </div>
          <div className="components-panel__item-box">
            <Field name="FullName" label="Full Name"/>
            <Field name="FirstName" label="First Name"/>
            <Field name="LastName" label="Last Name"/>
            <Field name="Address1" label="Address 1"/>
            <Field name="Address2" label="Address 2"/>
            <Field name="Country"/>
            <Field name="State" label="State/Region"/>
            <Field name="City"/>
            <Field name="PostCode" label="Zip/Post Code"/>
          </div>
        </div>
        <AddonSection title="E-commerce product cards" tiles={ byTitle['E-commerce product cards'] ?? [] } Field={ Field } openTeaser={ openTeaser } toggle={ toggle } openEntry={ openEntry }/>
        <AddonSection title="payment gateways" tiles={ byTitle['payment gateways'] ?? [] } Field={ Field } openTeaser={ openTeaser } toggle={ toggle } openEntry={ openEntry }/>
        { extraSections.map( section => (
          <AddonSection key={ section.title } title={ section.title } tiles={ section.tiles } Field={ Field } openTeaser={ openTeaser } toggle={ toggle } openEntry={ openEntry }/>
        ) ) }
      </div>
  )
}
