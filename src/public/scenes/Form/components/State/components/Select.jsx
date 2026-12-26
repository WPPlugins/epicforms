import React, { useMemo } from 'react'
import { useController, useFormContext } from 'react-hook-form'
import ReactSelect from 'react-select'
import { State } from 'country-state-city'

export default function Select ( {
  id, placeholder, fixed = true, source, options, required, errorEmptyData,
} ) {
  const {
    control,
    watch,
    getValues,
    formState: { defaultValues },
  } = useFormContext()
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

  /*
   * if `fixed` is 'TRUE' then `source` is a country code e.g. 'US'
   * so we check if there is a record in `defaults` for the `source`
   *
   * if `fixed` is 'FALSE' then `source` is a country component's tag
   * so we use useSelector to get linked field id by tag and see
   * its value inside react hook form values for the given field id
   */
  const countryCode = watch( source ) ?? getValues( source ) ?? ''

  const selectOptions = useMemo( () => {
    return (
        0 < placeholder.length ? [ { value: '', label: placeholder } ] : []
    )/*.concat(
        ( ! fixed && getCountryOptions( source ) ) || []
    )*/.concat(
        // ( fixed && getCountryOptions( countryCode ) ) || []
        getCountryOptions( countryCode ) || []
    )
  }, [ placeholder, countryCode ] )

  function getCountryOptions( country ) {
    return options[ country ]?.map( state => ( { value: state, label: state } ) )
        || State.getStatesOfCountry( country )
            .map( state => ( { value: state.name, label: state.name } ) )
  }

  return (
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
  )
}
