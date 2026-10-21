import React from 'react'
import { InputMask } from 'primereact/inputmask'

export default function Phone({
  id, label, showLabel, mask, placeholder,
  hint, showHint, tag, required, errorEmptyData, errorWrongData
}) {
  return (
    <>
      {
        showLabel &&
        <div className="constructor__component-title">
          { label }
        </div>
      }

      <InputMask
        key={ `react-input-mask_${id}` }
        mask={ mask }
        placeholder={ placeholder }
        className="input-default input-default_light"
      />

      {
        showHint &&
        <div className="constructor__component-description">
          { hint }
        </div>
      }
    </>
  )
}