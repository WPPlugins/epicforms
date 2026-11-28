import React from 'react'

/* Six dots: the whole field drags, this only says so. */
export function Grip() {
  return (
    <svg width="10" height="14" viewBox="0 0 10 14" aria-hidden="true" focusable="false">
      { [ 2, 7, 12 ].flatMap( y => [ 2, 8 ].map( x => <circle key={ `${ x }-${ y }` } cx={ x } cy={ y } r="1.4" fill="currentColor"/> ) ) }
    </svg>
  )
}

/* Line icons in the text colour, shared by the toolbar and the field menus */
export const DuplicateSVG = () => (
  <svg viewBox="0 0 16 16" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinejoin="round">
    <rect x="5" y="5" width="9" height="9" rx="1.5"/>
    <path d="M11 3.5V3a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1h.5"/>
  </svg>
)

export const TrashSVG = () => (
  <svg viewBox="0 0 16 16" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round">
    <path d="M2.5 4h11M6.5 4V2.5h3V4M4 4l.7 9.5h6.6L12 4M6.75 7v4M9.25 7v4"/>
  </svg>
)
