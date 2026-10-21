import React, { forwardRef } from 'react'
import { useSortable } from '@dnd-kit/sortable'

import {OptionsType, SortableStyle} from '../../index'

type OptionProps = {
  id: number
  value: string
  checked: boolean
  type: OptionsType
  handleOptionChange: (e: React.ChangeEvent<HTMLInputElement>) => void
  handleOptionRemove: (e: React.MouseEvent<HTMLDivElement>) => void
  handleOptionCheckbox: (value: string) => void
  handleOptionRadio: (value: string) => void
  style?: SortableStyle
}

export default forwardRef(function Option({ id, ...props }: OptionProps, ref: React.Ref<HTMLLIElement>) {

  const {
    value,
    checked,
    type,
    handleOptionChange,
    handleOptionRemove,
    handleOptionCheckbox,
    handleOptionRadio,
    ...sortable
  } = props

  const {
    listeners,
    setActivatorNodeRef,
  } = useSortable({ id })

  return (
      <li ref={ ref } { ...sortable } className="component-settings-options-item">
        <div className="component-settings__row component-settings__row_option">
          <div ref={setActivatorNodeRef} {...listeners} className="component-settings__move-row"/>
          <input
              type="text"
              className="input-default input-default_dark component-settings__input"
              value={ value }
              onChange={ handleOptionChange }
          />

          {
              'checkbox' === type && (
                  <div className="constructor__checkbox-container component-settings__checkbox-container">
                    <input
                        className="custom-checkbox"
                        type="checkbox"
                        name="checkbox"
                        checked={checked}
                        onChange={ e => handleOptionCheckbox( value ) }
                    />
                    <label/>
                  </div>
              )
          }

          {
              'radio' === type && (
                  <div className="constructor__radio-container component-settings__radio-container">
                    <input
                        className="custom-radio"
                        type="radio"
                        name="radio"
                        checked={checked}
                        onChange={ e => handleOptionRadio( value ) }
                    />
                    <label/>
                  </div>
              )
          }

          <div
              className="component-settings__del-input"
              onClick={ handleOptionRemove }
          />
        </div>
      </li>
  )
})