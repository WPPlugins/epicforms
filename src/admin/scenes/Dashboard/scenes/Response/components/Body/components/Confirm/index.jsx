import React from 'react'

export default function Confirm ({ id, label, value }) {
  return (
    <>
      <div className="response__item">
        <div className="response__item-title">
          { label }
        </div>
      </div>
      <div className="response__item">
        <div className="response__item-text">
          <div className="response__email">
            { value ? 'Yes' : 'No'}
          </div>
        </div>
      </div>
    </>
  )
}