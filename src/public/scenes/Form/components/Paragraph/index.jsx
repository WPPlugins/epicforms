import React from 'react'
import { useFormContext } from 'react-hook-form'

import RichText from './components/RichText'
import Textarea from './components/Textarea'

import { Error, Hint, Label } from '@epicformbuilder/public/form/components'

export default function Paragraph ({
  id, label, showLabel, showRich, placeholder,
  hint, showHint, tag, required, errorEmptyData,
}) {

  const {
    getFieldState,
    formState,
  } = useFormContext()
  const { invalid, error } = getFieldState( id, formState )

  return (
    <>
      {/* Rich mode renders a Quill editor (a contenteditable div, not a labelable
          control), so the caption can't associate via htmlFor — render it as a
          group caption in that case. The plain textarea carries id={ id }. */}
      { showLabel && <Label id={ id } label={ label } required={ required } group={ showRich } /> }

      {
        showRich
          ? <RichText id={ id } required={ required } errorEmptyData={ errorEmptyData } />
          : <Textarea id={ id } required={ required } errorEmptyData={ errorEmptyData } />
      }

      { showHint && <Hint hint={ hint }/> }

      { invalid && <Error error={ error?.message } /> }
    </>
  )
}
