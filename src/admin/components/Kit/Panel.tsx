import React, { ReactNode } from 'react'

/**
 * A white box with a thin border.
 *
 * @since 1.7.0
 */
export function Panel ( { children, className }: { children?: ReactNode, className?: string } ) {
  return <section className={ 'ef-panel' + ( className ? ' ' + className : '' ) }>{ children }</section>
}

/**
 * A panel's heading row: the title, an optional muted note beside it (such
 * as "2 products"), and controls pushed right.
 *
 * @since 1.7.0
 */
export function PanelHead ( { title, note, children }: { title: string, note?: ReactNode, children?: ReactNode } ) {
  return (
    <div className="ef-panel-head">
      { note
        ? <div className="ef-panel-head__title"><h3>{ title }</h3><span className="ef-panel-head__note">{ note }</span></div>
        : <h3>{ title }</h3> }
      { children ? <div className="ef-push">{ children }</div> : null }
    </div>
  )
}
