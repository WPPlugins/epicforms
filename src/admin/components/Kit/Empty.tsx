import React, { ReactNode } from 'react'

/**
 * A muted, centred line for an empty list.
 *
 * @since 1.7.0
 */
export default function Empty ( { children }: { children?: ReactNode } ) {
  return <p className="ef-empty">{ children }</p>
}
