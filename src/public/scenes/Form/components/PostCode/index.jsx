import React from 'react'
import { useFormContext } from 'react-hook-form'

import { Error, Hint, Label } from '@epicformbuilder/public/form/components'

export default function PostCode ({
  id, label, showLabel, placeholder,
  hint, showHint, tag, required, errorEmptyData,
}) {
  const {
    register,
    getFieldState,
    formState,
  } = useFormContext()
  const { invalid, error } = getFieldState( id, formState )

  const rules = {
    required: {
      value: required,
      message: errorEmptyData || 'Input is required',
    },
  }

  return (
      <>
        { showLabel && <Label id={ id } label={ label } required={ required } /> }

        <input
            id={ id }
            { ...register( id, rules ) }
            type="text"
            placeholder={ placeholder }
        />

        { showHint && <Hint hint={ hint }/> }

        { invalid && <Error error={ error?.message } /> }
      </>
  )
}
