import React from 'react'
import { InputMask } from 'primereact/inputmask'
import { useController } from 'react-hook-form'

import { Error, Hint, Label } from '@epicformbuilder/public/form/components'

export default function Phone({
  id, label, showLabel, placeholder, mask, alwaysShowMask, maskPlaceholder,
  hint, showHint, tag, required, errorEmptyData, errorWrongData,
}) {
  const {
    field,
    fieldState: { invalid, error },
  } = useController({
    name: id,
    rules: {
      required: {
        value: required,
        message: errorEmptyData || 'Input is required'
      },
      validate: {
        valid: value => {
          const isValid = 0 < value.length
              ? Array.from(mask).filter(char => char < 10).length === Array.from(value).filter(char => char < 10).length
              : true
          return isValid || ( errorWrongData || 'Phone number is not valid' )
        }
      },
    },
  })

  return (
    <>
      { showLabel && <Label id={ id } label={ label } /> }

      <InputMask
        id={ id }
        key={ `react-input-mask_${id}` }
        placeholder={ placeholder }
        mask={ mask }
        value={ field.value }
        onChange={ field.onChange }
      />

      { showHint && <Hint hint={ hint }/> }

      { invalid && <Error error={ error?.message } /> }
    </>
  )
}
