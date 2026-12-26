import React from 'react'
import { InputMask } from 'primereact/inputmask'
import { useController } from 'react-hook-form'

import { Error, Hint, Label } from '@epicformbuilder/public/form/components'

// InputMask's empty-slot character (its default slotChar).
const SLOT = '_'

// InputMask puts the caret on the first empty slot only when the field gains
// focus. A click on a field that already has it (e.g. one Steps focused on
// arrival) leaves the caret where the pointer landed; past the last slot,
// every key is dropped (#371). Pull such a caret back to the first empty
// slot; a caret inside the typed digits, or a selection, is left alone.
const toFirstSlot = ( event ) => {
  const input = event.currentTarget
  if ( input.selectionStart !== input.selectionEnd ) return
  const slot = input.value.indexOf( SLOT )
  if ( -1 !== slot && input.selectionStart > slot ) input.setSelectionRange( slot, slot )
}

export default function Phone({
  id, label, showLabel, placeholder, mask,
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
      { showLabel && <Label id={ id } label={ label } required={ required } /> }

      <InputMask
        id={ id }
        key={ `react-input-mask_${id}` }
        placeholder={ placeholder }
        mask={ mask }
        value={ field.value }
        onChange={ field.onChange }
        onClick={ toFirstSlot }
      />

      { showHint && <Hint hint={ hint }/> }

      { invalid && <Error error={ error?.message } /> }
    </>
  )
}
