import React from 'react'
import { useFormContext } from 'react-hook-form'

import { Label, Hint, Error } from '@epicformbuilder/public/form/components';

export default function Email ({
  id, label, showLabel, placeholder, hint, showHint,
  tag, required, errorEmptyData, errorWrongData,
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
      message: errorEmptyData || 'Input is required'
    },
    pattern: {
      value: /(?:[a-z0-9!#$%&'*+/=?^_`{|}~-]+(?:\.[a-z0-9!#$%&'*+/=?^_`{|}~-]+)*|"(?:[\x01-\x08\x0b\x0c\x0e-\x1f\x21\x23-\x5b\x5d-\x7f]|\\[\x01-\x09\x0b\x0c\x0e-\x7f])*")@(?:(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]*[a-z0-9])?|\[(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?|[a-z0-9-]*[a-z0-9]:(?:[\x01-\x08\x0b\x0c\x0e-\x1f\x21-\x5a\x53-\x7f]|\\[\x01-\x09\x0b\x0c\x0e-\x7f])+)\])/,
      message: errorWrongData || 'Email is not valid'
    }
  }

  return (
    <>
      { showLabel && <Label id={ id } label={ label } required={ required } /> }

      <input
        id={ id }
        type="text"
        placeholder={ placeholder }
        { ...register( id, rules ) }
      />

      { invalid && <Error error={ error?.message } /> }

      { showHint && <Hint hint={ hint }/> }

    </>
  )
}
