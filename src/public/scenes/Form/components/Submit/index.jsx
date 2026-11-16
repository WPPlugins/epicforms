import React from 'react'
import { useFormContext } from 'react-hook-form'

import { Error } from '@epicformbuilder/public/form/components'

export default function Submit({ id, label }) {

  const { formState: { isSubmitting, errors }, BesideSubmit } = useFormContext()

  return (
    <>
      <input
        type="submit"
        className="border py-2"
        disabled={ isSubmitting }
        value={ label }
      />
      { BesideSubmit && <BesideSubmit /> }
    </>
  )
}
