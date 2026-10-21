import React from 'react'

export default function Title ({ id, label, hint, showLabel, showHint }) {
  return (
    <>
      {
        showLabel &&
        <div className="top-title">
          { label }
        </div>
      }

      {
        showHint &&
        <div className="top-title__subtitle">
          { hint }
        </div>
      }
    </>
  )
}
