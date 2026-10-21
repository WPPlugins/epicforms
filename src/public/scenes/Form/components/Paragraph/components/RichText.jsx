import React, { useRef, useEffect } from 'react'
import { useController, useFormContext } from 'react-hook-form'

import QuillEditor from '@epicformbuilder/common/components/QuillEditor'

export default function RichText ( {
  id, required, errorEmptyData,
} ) {

  const quillRef = useRef()

  const {
    control,
    formState: { isSubmitSuccessful },
  } = useFormContext()

  const {
    field,
  } = useController({
    name: id,
    control,
    rules: {
      required: {
        value: required,
        message: errorEmptyData || 'Input is required',
      },
    },
  })

  // Reset local component's state when form is submitted successfully.
  useEffect(() => {
    if ( isSubmitSuccessful ) {
      quillRef.current.root.innerHTML = ''
    }
  }, [ isSubmitSuccessful ] )

  return (
    <QuillEditor
        ref={ quillRef }
        readOnly={ false }
        defaultValue={ field.value || '' }
        onChange={ field.onChange }
    />
  )
}
