import React from 'react'
import ReactSelect from 'react-select'

type Option = {
  value: string,
  label: string
}

type SelectProps = {
  id: string
  label: string
  showLabel: boolean
  placeholder: string
  options: string[]
  defaults: string[]
  hint: string
  showHint: boolean
  tag: string
  required: boolean
  errorEmptyData: string
}

export default function Select( {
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
}: SelectProps ) {

  /**
   * `react-select` accepts Option object as a basis for its options handling,
   * we must convert our string[] into Option[].
   */
  const selectOptions = options.map(
    ( option: string ): Option => ({ value: option, label: option })
  )

  return (
    <>
      {
        showLabel &&
        <div className="constructor__component-title">
          { label }
        </div>
      }
      <div className="constructor__component-custom_select">
        <ReactSelect
          className="react-select"
          classNamePrefix="select"
          placeholder={ placeholder }
          options={ selectOptions }
          value={ 0 < defaults.length ? ({ value: defaults[0], label: defaults[0] }) : null }
        />
      </div>
      {
        showHint &&
        <div className="constructor__component-description">
          { hint }
        </div>
      }
    </>
  )
}
