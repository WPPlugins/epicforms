import React, { useCallback } from 'react'
import { useDispatch } from 'react-redux'
import uuid4 from 'uuid4'

import CloseSVG from '@epicformbuilder/admin/images/close.svg?react'

import { getIcon } from '@epicformbuilder/admin/editor/components/icons'
import { getDefaults } from '@epicformbuilder/admin/editor/components/defaults'
import AddonTeaserTile from '@epicformbuilder/admin/editor/components/AddonTeaserTile'
import AddonTeaserNote from '@epicformbuilder/admin/editor/components/AddonTeaserTile/Note'

import { maxPerForm, exclusiveGroup } from '../../../../data/limits'
import { addonCatalog } from '../../../../data/addonCatalog'
import { buildPaletteSections, interleaveWithCore } from '../../../../data/addonPalette'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import usePackageWatch from '@epicformbuilder/admin/hooks/PackageWatch'
import useAddonTeaserNote from '@epicformbuilder/admin/hooks/AddonTeaserNote'
import { addAction } from '@epicformbuilder/admin/data'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'

// Core "email" tiles, as an ordered list rather than one-by-one JSX, so an
// add-on tile can be interleaved without special-casing the markup. The
// Confirmation email is stored as `Autoresponder`, its name as an add-on;
// its tile says just "Confirmation" to fit.
const EMAIL_CORE = [ { name: 'Notification' }, { name: 'Autoresponder', label: 'Confirmation' } ]
// Core "other" tiles; an add-on's tiles for the section follow.
const OTHER_CORE = [ { name: 'Redirect', twinSize: true } ]

// Core "spam protection" tiles, Turnstile first since it's the one we
// suggest. A form takes one of them (exclusive group `captcha`).
const SPAM_CORE = [
  { name: 'Turnstile', label: 'Turnstile' },
  { name: 'HCaptcha', label: 'hCaptcha' },
  { name: 'ReCaptchaV3', label: 'reCAPTCHA v3' },
]

// Core "instant alerts" tiles: a message in a chat app for each new entry.
// A form can have several of each.
const ALERTS_CORE = [
  { name: 'Telegram', label: 'Telegram' },
  { name: 'Slack', label: 'Slack' },
  { name: 'Discord', label: 'Discord' },
]

function Button( componentAmounts ) {

  const dispatch = useDispatch()

  const handleAddAction = useCallback(( component ) => {
      const { properties } = getDefaults( component )
      dispatch( addAction( uuid4(), component, properties ) )
    },
  [dispatch]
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

/** A whole section built only from add-on/teaser tiles (core has no hardcoded tiles for it). Hidden when empty. */
function AddonSection( { title, tiles, Action, openTeaser, toggle, openEntry } ) {
  if ( 0 === tiles.length ) return null

  return (
    <div className="components-panel__section">
      <div className="components-panel__section-title">{ title }</div>
      <div className="components-panel__item-box">
        { tiles.map( tile => <TileView key={ tile.name } item={ tile } Action={ Action } openTeaser={ openTeaser } toggle={ toggle }/> ) }
      </div>
      { openEntry?.title === title && <AddonTeaserNote entry={ openEntry.entry }/> }
    </div>
  )
}

export default function Components() {

  const { actions } = usePackageWatch()
  const { close: closeSidebar } = useSidebar()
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

  return (
    <div className="components-panel-content">
      <div className="components-panel__section components-panel__section_flex">
        <div className="flex">
          <span className="btn btn__close-panel" onClick={ e => closeSidebar() }>
            <CloseSVG/>
          </span>
          <div className="components-panel__title">
            Components
          </div>
        </div>
      </div>
      <div className="components-panel__section">
        <div className="components-panel__section-title">
          email
        </div>
        <div className="components-panel__item-box">
          { interleaveWithCore( EMAIL_CORE, byTitle.email ?? [] ).map( item =>
            <TileView key={ item.name } item={ item } Action={ Action } openTeaser={ openTeaser } toggle={ toggle }/>
          ) }
        </div>
        { 'email' === openEntry?.title && <AddonTeaserNote entry={ openEntry.entry }/> }
      </div>
      <div className="components-panel__section">
        <div className="components-panel__section-title">
          instant alerts
        </div>
        <div className="components-panel__item-box">
          { interleaveWithCore( ALERTS_CORE, byTitle[ 'instant alerts' ] ?? [] ).map( item =>
            <TileView key={ item.name } item={ item } Action={ Action } openTeaser={ openTeaser } toggle={ toggle }/>
          ) }
        </div>
        { 'instant alerts' === openEntry?.title && <AddonTeaserNote entry={ openEntry.entry }/> }
      </div>
      <div className="components-panel__section">
        <div className="components-panel__section-title">
          spam protection
        </div>
        <div className="components-panel__item-box">
          { interleaveWithCore( SPAM_CORE, byTitle[ 'spam protection' ] ?? [] ).map( item =>
            <TileView key={ item.name } item={ item } Action={ Action } openTeaser={ openTeaser } toggle={ toggle }/>
          ) }
        </div>
        { 'spam protection' === openEntry?.title && <AddonTeaserNote entry={ openEntry.entry }/> }
      </div>
      <AddonSection title="integrations" tiles={ byTitle.integrations ?? [] } Action={ Action } openTeaser={ openTeaser } toggle={ toggle } openEntry={ openEntry }/>
      <div className="components-panel__section">
        <div className="components-panel__section-title">
          other
        </div>
        <div className="components-panel__item-box">
          { interleaveWithCore( OTHER_CORE, byTitle.other ?? [] ).map( item =>
            <TileView key={ item.name } item={ item } Action={ Action } openTeaser={ openTeaser } toggle={ toggle }/>
          ) }
        </div>
        { 'other' === openEntry?.title && <AddonTeaserNote entry={ openEntry.entry }/> }
      </div>
      { extraSections.map( section => (
        <AddonSection key={ section.title } title={ section.title } tiles={ section.tiles } Action={ Action } openTeaser={ openTeaser } toggle={ toggle } openEntry={ openEntry }/>
      ) ) }
    </div>
  )
}
