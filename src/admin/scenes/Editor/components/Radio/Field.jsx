import React from 'react'

export default function Radio({ id, label, showLabel, showOther, inline, options, defaults, hint, showHint, tag, required, errorEmptyData }) {

  const radios = options.map(
    (label, index) => {
      return (
        <div key={ index } className="constructor__radio-container">
          <input id={ `radio${id}${index}` } className="custom-radio" type="radio" value={ label } checked={ -1 < defaults.indexOf(label)} onChange={ e => e } />
          <label htmlFor={ `radio${id}${index}` }>{label}</label>
        </div>
      )
    }
  ).concat(
    showOther ? [(
      <div key={ `${id}_${options.length}` } className="constructor__checkbox-container">
        <input id={ `checkbox_${id}_${options.length}` } className="custom-checkbox" value="other" onChange={ e => e } />
        <label htmlFor={ `checkbox_${id}_${options.length}` }>
          <input className="input-default input-default_light input-other" type="text" readOnly="readOnly" />
        </label>
      </div>
    )] : []
  )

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
        inline ? (
          <div className="flex">
            { radios }
          </div>
        ) : radios
      }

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