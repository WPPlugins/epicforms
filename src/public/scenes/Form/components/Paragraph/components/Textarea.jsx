import React from 'react'
import { useFormContext } from 'react-hook-form'

export default function Textarea ( {
  id, required, errorEmptyData,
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
    <textarea
      id={ id }
      { ...register( id, rules ) }
    />
  )
}
