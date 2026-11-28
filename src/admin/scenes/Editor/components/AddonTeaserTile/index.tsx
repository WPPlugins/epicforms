import React from 'react'

import { getIcon } from '../icons'
import type { CatalogEntry } from '../../data/addonCatalog'
import { addonNoteId } from './Note'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { activateTeaser } from '../../data/addonPalette'

interface Props {
  entry: CatalogEntry
  twinSize?: boolean
  isOpen: boolean
  onToggle: () => void
}

/**
 * A greyed "crown" teaser tile for a component that ships in a separate
 * add-on plugin. Looks like a normal palette tile but is informational
 * only: it can never add a component to the form (no click-to-add, no
 * drag) — activating it (click, or Enter/Space) only toggles a small note
 * naming the add-on, with a "Learn more" link (rendered separately, by
 * `AddonTeaserNote`, in flow below the section — see there), unless an
 * add-on registered `admin.upgrade`, which then handles it. WP.org
 * Guideline 5 allows pointing out features a separate plugin provides;
 * this must stay free of prices, modals and
 * "Upgrade"/"Pro"/"Premium"/"Unlock"/"Buy" wording.
 */
export default function AddonTeaserTile( { entry, twinSize = false, isOpen, onToggle }: Props ) {
  const Icon = getIcon( entry.component )
  const noteId = addonNoteId( entry.component )
  const activate = () => activateTeaser( entry, PluginsLoader.adminParts(), onToggle )

  const className = 'components-panel__item components-panel__item_addon'
    + ( twinSize ? ' components-panel__item_half' : '' )

  return (
    <div
      className={ className }
      role="button"
      tabIndex={ 0 }
      // Always disabled: activating a teaser can never add the component to
      // the form (no click-to-add, no drag) — it only toggles the note
      // below (aria-expanded/aria-controls describe that toggle).
      aria-disabled="true"
      aria-expanded={ isOpen }
      aria-controls={ noteId }
      aria-label={ `${ entry.label } — available in Epic Forms Pro` }
      data-addon-teaser={ entry.component }
      onClick={ activate }
      onKeyDown={ e => {
        if ( 'Enter' === e.key || ' ' === e.key ) {
          e.preventDefault()
          activate()
        }
      } }
    >
      <div className="components-panel__item-icon"><Icon/></div>
      <div className="components-panel__item-text">{ entry.label }</div>
    </div>
  )
}
