import React, { ReactNode } from 'react'

/**
 * A page title with an optional muted line beside it and controls pushed right.
 *
 * @since 1.7.0
 */
export default function TitleRow ( { title, sub, children }: { title: string, sub?: ReactNode, children?: ReactNode } ) {
  return (
    <div className="ef-title-row">
      <h2>{ title }</h2>
      { sub ? <span className="ef-title-row__sub">{ sub }</span> : null }
      { children ? <div className="ef-push">{ children }</div> : null }
    </div>
  )
}
