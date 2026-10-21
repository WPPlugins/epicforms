import React from 'react'

export default function Title ({ id, label, hint, showLabel, showHint }) {
  return (
    <>
      {
        showLabel &&
          <h2 className="wp-block-heading text-xl font-semibold">
            { label }
          </h2>
      }

      {
        showHint &&
          <p className="text-sm text-gray-500">
            { hint }
          </p>
      }
    </>
  )
}
