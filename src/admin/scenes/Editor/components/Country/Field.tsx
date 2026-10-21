import React from 'react'
import ReactSelect from 'react-select'
import { Country as Countries, ICountry } from 'country-state-city'

type CountryProps = {
  id: string
  label: string
  showLabel: boolean
  placeholder: string
  options: ICountry[]
  defaults: ICountry[]
  hint: string
  showHint: boolean
  tag: string
  required: boolean
  errorEmptyData: string
}

export default function Country({
  id,
  label,
  showLabel,
  placeholder,
  options,
  defaults,
  hint,
  showHint,
  tag,
  required,
  errorEmptyData
}: CountryProps) {
  const countries = options || Countries.getAllCountries()

  return (
    <>
      {
        showLabel && (
          <div className="constructor__component-title">
            { label }
          </div>
        )
      }
      <div className="constructor__component-custom_select">
        <ReactSelect
          className="react-select"
          classNamePrefix="select"
          placeholder={ placeholder }
          options={ countries }
          value={ 0 < defaults.length ? Countries.getCountryByCode(defaults[0].isoCode) : null }
          getOptionLabel={ ( option: ICountry ) => `${ option.flag } ${ option.name }` }
          getOptionValue={ ( option: ICountry ) => option.isoCode }
        />
      </div>
      {
        showHint && (
          <div className="constructor__component-description">
            { hint }
          </div>
        )
      }
    </>
  )
}
