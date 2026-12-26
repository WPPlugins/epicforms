import React from 'react'
import DatePicker from 'react-datepicker'
import {useController, useFormContext} from 'react-hook-form'

import 'react-datepicker/dist/react-datepicker.css'

import { Label, Hint, Error } from '@epicformbuilder/public/form/components'

export default function Time ({
  id, label, showLabel, placeholder, format, hint,
  showHint, tag, required, errorEmptyData,
}) {

  const { control } = useFormContext()
  const {
    field,
    fieldState: { invalid, error },
  } = useController( {
    name: id,
    control,
    rules: {
      required: {
        value: required,
        message: errorEmptyData || 'Input is required'
      },
    },
  } )

  const CustomInput = ( { value, onClick, onChange } ) => (
    <input
      id={ id }
      ref={ field.ref }
      value={ value }
      onClick={ onClick }
      onChange={ onChange }
      placeholder={ placeholder }
      type="text"
    />
  )

  return (
    <>
      { showLabel && <Label id={ id } label={ label } required={ required } /> }

      <DatePicker
        { ...field }
        customInput={ <CustomInput /> }
        selected={ field.value }
        showTimeSelect
        showTimeSelectOnly
        timeIntervals={ 15 }
        timeCaption={ label }
        timeFormat={ format || 'h:mm aa' }
        dateFormat={ format || 'h:mm aa' }
        popperPlacement="bottom-start"
        showPopperArrow={ false }
        popperModifiers={{
          flip: {
            enabled: false,
          },
          preventOverflow: {
            enabled: true,
            escapeWithReference: false,
            boundariesElement: 'viewport',
          }
        }}
      />

      { showHint && <Hint hint={ hint } /> }

      { invalid && <Error error={ error?.message } /> }
    </>
  )
}
