import React from 'react'

export default function GeneralHint ({ show, hint }) {
  return (
    <>
      {
        show &&
        <p className="constructor__component-description">
          { hint }
        </p>
      }
    </>
  )
}
