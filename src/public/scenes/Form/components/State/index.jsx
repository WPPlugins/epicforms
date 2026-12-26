import React from 'react'
import { useFormContext } from 'react-hook-form'

import './index.css'

import Select from './components/Select'
import Text from './components/Text'

import { Label, Hint, Error } from '@epicformbuilder/public/form/components'

export default function State ({
  id, label, showLabel, placeholder,
  showSelect, fixed, source, options, defaults,
  hint, showHint, tag, required, errorEmptyData,
}) {
  const {
    getFieldState,
    formState,
  } = useFormContext()
  const { invalid, error } = getFieldState( id, formState )

  return (
    <>
      { showLabel && <Label id={ id } label={ label } required={ required } /> }

      {
        showSelect
          ? <Select
                id={ id }
                required={ required }
                placeholder={ placeholder }
                fixed={ fixed }
                source={ source }
                options={ options }
                errorEmptyData={ errorEmptyData }
            />
          : <Text
                id={ id }
                placeholder={ placeholder }
                required={ required }
                errorEmptyData={ errorEmptyData }
            />
      }

      { showHint && <Hint hint={ hint }/> }

      { invalid && <Error error={ error?.message } /> }
    </>
  )
}
