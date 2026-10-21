import React from 'react'
export default function Error ({ error }) {
  return (
    <p className="field-error">
      { error }
    </p>
  )
}
