import React, { useMemo } from 'react'
import ReactSelect from 'react-select'
import { Country as Countries } from 'country-state-city'
import { useController, useFormContext } from 'react-hook-form'

import { Label, Hint, Error } from '@epicformbuilder/public/form/components'

export default function Country({
  id, label, showLabel, placeholder, options, defaults,
  hint, showHint, tag, required, errorEmptyData,
}) {
  const countries = 0 < options.length ? options : Countries.getAllCountries()
  const selectOptions = useMemo( () => {
    return (
        ( 0 < placeholder.length ? [{ value: '', label: placeholder }] : [] )
        .concat( countries.map( c => ( { value: c.isoCode, label: c.name } ) ) )
    )
  }, [ placeholder, options ] )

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

  return (
    <>
      { showLabel && <Label id={ id } label={ label } required={ required } /> }

      <ReactSelect
          { ...field }
          inputId={ id }
          unstyled
          className="tw-select"
          classNamePrefix="tw-select"
          options={ selectOptions }
          value={ selectOptions.find( ( opt ) => opt.value === field.value ) || '' }
          onChange={ ( selected ) => field.onChange( selected?.value || '' ) }
      />

      { showHint && <Hint hint={ hint }/> }

      { invalid && <Error error={ error?.message } /> }
    </>
  )
}
