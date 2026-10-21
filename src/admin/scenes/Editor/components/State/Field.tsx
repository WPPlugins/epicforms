import React from 'react'
import ReactSelect from 'react-select'
import { State as States, IState } from 'country-state-city'

import './index.css'

type StateProps = {
  id: string
  label: string
  showLabel: boolean
  placeholder: string
  showPlaceholder: boolean
  showSelect: boolean
  fixed: boolean
  source: string
  options: Record<string, IState[]>
  defaults: Record<string, IState[]>
  hint: string
  showHint: boolean
  tag: string
  required: boolean
  errorEmptyData: boolean
}

export default function State ({
  id, label, showLabel, placeholder, showPlaceholder,
  showSelect, fixed, source, options, defaults,
  hint, showHint, tag, required, errorEmptyData
}: StateProps) {

  /*
   * if `fixed` is 'TRUE' then `source` is a country code e.g. 'US'
   * so we check if there is a record in `defaults` for the `source`
   *
   * if `fixed` is 'FALSE' then `source` is a country component's tag
   * so we use useSelector to get linked field value by tag and see
   * its value inside `submission` redux store, then we check if there
   * is a record in `defaults` for the linked field's value
   */

  return (
    <>
      {
        showLabel &&
        <div className="constructor__component-title">
          { label }
        </div>
      }

      {
        showSelect ? (
          <div className="constructor__component-custom_select">
            <ReactSelect
              className="react-select"
              classNamePrefix="select"
              placeholder={ placeholder }
              options={ options[source] || States.getStatesOfCountry(source) }
              value={ defaults[source] || null }
              getOptionLabel={ (option: IState) => option.name }
              getOptionValue={ (option: IState) => option.isoCode }
            />
          </div>
        ) : (
          <input
            type="text"
            className="input-default input-default_light"
            { ...( showPlaceholder && { placeholder } ) }
          />
        )
      }

      {
        showHint &&
        <div className="constructor__component-description">
          { hint }
        </div>
      }
    </>
  )
}
