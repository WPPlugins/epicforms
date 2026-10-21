import React from 'react'

export default function FirstName({ id, label, showLabel, placeholder, hint, showHint, tag, required, errorEmptyData }) {
  return (
    <>
      {
        showLabel ? (
          <div className="constructor__component-title">
            { label }
          </div>
        ) : null
      }
      <input type="text" className="input-default input-default_light" placeholder={ placeholder } readOnly="readOnly" />
      {
        showHint ? (
          <div className="constructor__component-description">
            { hint }
          </div>
        ) : null
      }
    </>
  )
}