import React from 'react'

export default function Checkbox ({ id, label, value }) {
  return (
    <>
      <div className="response__item">
        <div className="response__item-title">
          { label }
        </div>
      </div>
      <div className="response__item">
        <div className="response__item-text">
          {
            Array.isArray(value)
              ? 0 < value.length ? value.map((v, idx) => (
                <div key={ `option_${ id }_${ idx }` } className="response__checkbox">
                  <span>Option: </span> { v }
                </div>
              )) : <em>empty</em>
              : value || <em>empty</em>
          }
        </div>
      </div>
    </>
  )
}