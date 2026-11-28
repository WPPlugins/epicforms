import React from 'react'

const Plus = () => (
  <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden="true" focusable="false">
    <path d="M8 3v10M3 8h10"/>
  </svg>
)

const Outline = () => (
  <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" aria-hidden="true" focusable="false">
    <path d="M2.5 4h1M6 4h7.5M2.5 8h1M6 8h7.5M2.5 12h1M6 12h7.5"/>
  </svg>
)

/* A folded column: a thin strip on its edge, with the icon and name of what it opens */
export default function Rail( { side, label, expanded, onClick } ) {
  return (
    <button type="button" className={ `editor-rail editor-rail_${ side }` } onClick={ onClick } aria-expanded={ expanded }>
      <span className="editor-rail__icon">{ 'list' === side ? <Plus/> : <Outline/> }</span>
      <span className="editor-rail__label">{ label }</span>
    </button>
  )
}
