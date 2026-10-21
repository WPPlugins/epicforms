import React from 'react'

import CloseSVG from '../../../../images/close.svg?react'
import { useForm } from 'react-hook-form'

export default function DuplicateForm ({ data, onSubmit, onClose }) {

  const { register, handleSubmit, errors } = useForm({
    validateCriteriaMode: 'all'
  })

  const validation = {
    title: {
      required: true,
      maxLength: 255
    },
    description: {}
  }

  let newTitle = data.title + ' New';

  return (
    <div className="popup popup_edit-form">
      <div className="popup__close" onClick={ onClose }>
        <CloseSVG/>
      </div>
      <div className="popup__title">
        Duplicate Form
      </div>
      <div className="popup__subtitle">
        Please, enter new form title and description below
      </div>
      <div className="popup__content">
        <span className="input-error">
          {errors?.name?.type === 'required' && 'Form name input is required'}
          {errors?.name?.type === 'maxLength' && 'Form name input exceed 255 characters'}
        </span>
        <div className="required">
          <input
            type="text"
            name="title"
            ref={ register(validation.title) }
            className="input"
            placeholder="Form title"
            defaultValue={ newTitle }
          />
        </div>
        <textarea
          name="description"
          ref={ register(validation.description) }
          rows="10"
          cols="30"
          className="textarea"
          placeholder="Form description"
          defaultValue={ data.description }
        />
        <button
          className="btn btn__submit btn__submit_green"
          onClick={ handleSubmit(onSubmit) }
        >
          Duplicate
        </button>
      </div>
    </div>
  )
}