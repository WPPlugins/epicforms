import React, { useLayoutEffect, useRef, useState } from 'react'
import { useFormContext } from 'react-hook-form'

import { Error } from '@epicformbuilder/public/form/components'

export default function Submit({ id, label }) {

  const { formState: { isSubmitting, errors }, BesideSubmit } = useFormContext()

  // In the WordPress block (epicforms--theme) the button carries the core
  // Button block's classes, so the theme styles it like that block.
  // Not elsewhere (Elementor, Wix), where the form keeps its own look.
  const ref = useRef( null )
  const [ themed, setThemed ] = useState( false )
  useLayoutEffect( () => {
    setThemed( Boolean( ref.current?.closest( '.epicforms--theme' ) ) )
  }, [] )

  return (
    <>
      <input
        ref={ ref }
        type="submit"
        className={ themed ? 'wp-block-button__link wp-element-button border py-2' : 'border py-2' }
        disabled={ isSubmitting }
        value={ label }
      />
      { BesideSubmit && <BesideSubmit /> }
    </>
  )
}
