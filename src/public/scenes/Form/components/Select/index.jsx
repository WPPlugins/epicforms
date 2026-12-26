/**
 * With react-select with work with a simple value, not an object which react-select uses.
 * We use useController from react-hook-form to control the value and useController can work
 * with a simple value only, so we need to convert the value to a simple value manually.
 */
import React, { useMemo } from 'react'
import ReactSelect from 'react-select'
import { useController, useFormContext } from 'react-hook-form'

import { Label, Hint, Error } from '@epicformbuilder/public/form/components'

export default function Select ({
  id, label, showLabel, placeholder, options, defaults,
  hint, showHint, tag, required, errorEmptyData,
}) {
  const selectOptions = useMemo( () => {
    return (
        ( placeholder.length > 0 ? [{ value: '', label: placeholder }] : [] )
        .concat( options.map( i => ( { value: i, label: i } ) ) )
    );
  }, [ placeholder, options ] );

  const { control } = useFormContext()
  const {
    field: { value, onChange, ...rest },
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

  return (
    <>
      { showLabel && <Label id={ id } label={ label } required={ required } /> }

      <ReactSelect
        inputId={ id }
        unstyled
        className="tw-select"
        classNamePrefix="tw-select"
        options={ selectOptions }
        value={ selectOptions.find( ( opt ) => opt.value === value ) || '' }
        onChange={ ( selected ) => onChange( selected?.value || '' ) }
        { ...rest }
      />

      { showHint && <Hint hint={ hint }/> }

      { invalid && <Error error={ error?.message } /> }
    </>
  )
}
