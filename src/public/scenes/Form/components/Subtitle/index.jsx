import React from 'react'

export default function Subtitle({ id, label, showLabel, hint, showHint }) {
  return (
    <>
      {
        showLabel &&
          <h3 className="wp-block-heading text-xl font-semibold">
            { label }
          </h3>
      }

      {
        showHint &&
          <p className="text-sm text-gray-500">
            { hint }
          </p>
      }

      <hr />
    </>
  )
}
