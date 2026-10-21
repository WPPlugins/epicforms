import React from 'react'

export default function Email ({ id, label, value }) {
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
            { value ? <a href={ `mailto:${ value }` }>{ value }</a> : <em>empty</em> }
          </div>
        </div>
      </div>
    </>
  )
}