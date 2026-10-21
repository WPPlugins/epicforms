import React from 'react'

export default function Subtitle({ id, label, showLabel, hint, showHint }) {
  return (
    <>
      {
        showLabel ? (
          <div className="constructor__component-title">
            { label }
          </div>
        ) : null
      }

      {
        showHint ? (
          <div className="top-title__subtitle">
            { hint }
          </div>
        ) : null
      }
      <hr/>
    </>
  )
}