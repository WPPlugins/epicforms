import React, { useEffect, useState } from 'react';
import { useController, useFormContext } from 'react-hook-form';

import { Error, Hint, Label } from '@epicformbuilder/public/form/components';

export default function Checkbox({
  id, label, showLabel, showOther, inline, options,
  defaults, hint, showHint, tag, required, errorEmptyData,
}) {

  const [ other, setOther ] = useState( { checked: false, value: '', dirty: false } )

  const {
    control,
    setValue,
    setError,
    clearErrors,
    formState: { isSubmitSuccessful },
  } = useFormContext()

  const {
    field: { value = [], onChange, ...rest },
    fieldState: { invalid, error },
  } = useController( {
    name: id,
    control,
    rules: {
      required: {
        value: required,
        message: errorEmptyData || 'Input is required',
      },
    },
  } )

  // Reset local component's state when form is submitted successfully.
  useEffect(() => {
    if ( isSubmitSuccessful ) {
      setOther( { checked: false, value: '', dirty: false } )
    }
  }, [ isSubmitSuccessful ] )

  // Control the "Other" checkbox and input.
  useEffect(() => {
    if ( ! other.checked && other.dirty ) {
      return setValue( id, value.filter( v => options.includes( v ) ), { shouldValidate: true, shouldDirty: true } )
    }

    if ( other.checked && other.dirty ) {
      if ( '' === other.value.trim() ) {
        setValue( id, value.filter( v => options.includes( v ) ), { shouldValidate: true, shouldDirty: true } )
        return setError( id, { type: 'manual', message: errorEmptyData || 'Please specify Other value' } )
      }
      setValue( id, [ ...value.filter( v => options.includes( v ) ), other.value ] )
      clearErrors( id )
    }
  }, [ other.value, other.checked ] )

  const checkboxes = () => options.map(
    ( label, index ) => {
      return (
        <label key={ `${ id }-${ index }` }>
          <input
              type="checkbox"
              value={ label }
              checked={ value.includes( label) }
              onChange={ e => {
                const newValue = e.target.checked
                  ? [ ...value, label ]
                  : value.filter( v => v !== label )
                onChange( newValue )
              } }
              { ...rest }
          />
          <span className="text-sm">{ label }</span>
        </label>
      )
    }
  ).concat(
    showOther && [
      (
        <div
            key={ `${ id }-other-checkbox` }
            className="flex items-center gap-2"
        >
          <input
              id={ `${ id }-other-checkbox` }
              type="checkbox"
              checked={ other.checked }
              onChange={ e => setOther( { ...other, checked: e.target.checked, dirty: true } ) }
          />
          <label htmlFor={ `${ id }-other-checkbox` } className="text-sm">Other</label>
          <input
              type="text"
              placeholder="Please specify"
              className="border rounded px-2 py-1 text-sm flex-1"
              value={ other.value }
              onChange={ e => setOther( { ...other, value: e.target.value, dirty: true } ) }
          />
        </div>
      )
    ]
  )

  const view = inline ? 'flex-row flex-wrap gap-4' : 'flex-col gap-2';

  return (
      <>
        { showLabel && <Label id={ id } label={ label } required={ required } group/> }

        <div className={ `flex ${ view }` } role="group" aria-label={ label }>
          { checkboxes() }
        </div>

        { showHint && <Hint hint={ hint }/> }

        { invalid && <Error error={ error?.message } /> }
      </>
  )
}
