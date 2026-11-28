import type { SidebarProps } from '../../../contexts/Sidebar'

export type EditorTab = 'general' | 'fields' | 'actions'
export type RightPanel = 'form' | 'actions' | 'settings' | null

/** The editor tab a route shows (`/editor/<uid>/<tab>`); Fields when unclear. */
export function editorTab ( pathname: string ): EditorTab {
  const tab = pathname.match( /\/editor\/[^/]+\/(general|fields|actions)\b/ )?.[ 1 ]
  return ( tab ?? 'fields' ) as EditorTab
}

/**
 * What the right-hand panel shows: the selected field's or action's settings
 * while it exists on this tab, else the tab's own panel (Form on Fields,
 * Actions on Actions). General has no right panel.
 */
export function rightPanel ( tab: EditorTab, sidebar: SidebarProps, selectionExists: boolean ): RightPanel {
  if ( 'general' === tab ) {
    return null
  }
  const own = 'fields' === tab ? sidebar.settings.fields : sidebar.settings.actions
  if ( '' !== sidebar.settings.id && own && selectionExists ) {
    return 'settings'
  }
  return 'fields' === tab ? 'form' : 'actions'
}

/**
 * How far to slide the form left (px) so the selected field clears the
 * settings panel sliding over the form's right side, keeping `gap` around it.
 * A field that can't fit beside the panel at all stays put, so its left edge
 * stays in view. Positions are viewport x coordinates of the untranslated form.
 */
export function overlayShift ( itemRight: number, panelLeft: number, itemLeft = -Infinity, columnLeft = -Infinity, gap = 24 ): number {
  const needed = Math.ceil( itemRight + gap - panelLeft )
  const fits = itemRight - itemLeft + 2 * gap <= panelLeft - columnLeft
  return fits && needed > 0 ? needed : 0
}

/**
 * The folded columns' rails, named for what they open (null: no rail). The
 * list folds below 1040px (`roomy`), the right panel below 1620px (`wide`).
 * General has neither column.
 */
export function rails ( tab: EditorTab, wide: boolean, roomy: boolean ): { list: string | null, panel: string | null } {
  if ( 'general' === tab ) {
    return { list: null, panel: null }
  }
  const fields = 'fields' === tab
  return {
    list: roomy ? null : fields ? 'Add field' : 'Add action',
    panel: wide ? null : fields ? 'Form outline' : 'Action options',
  }
}
