import { ICountry } from 'country-state-city'

export type CountryProps = {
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