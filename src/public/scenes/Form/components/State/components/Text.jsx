import React from 'react'
import { useFormContext } from 'react-hook-form'

export default function Text ( {
  id, placeholder, required, errorEmptyData,
} ) {
  const {
    register,
  } = useFormContext()

  const rules = {
    required: {
      value: required,
      message: errorEmptyData || 'Input is required'
    },
  }

  return (
      <input
          id={ id }
          { ...register( id, rules ) }
          type="text"
          placeholder={ placeholder }
      />
  )
}
