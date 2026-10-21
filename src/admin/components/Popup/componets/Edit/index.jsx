import React from 'react'
import { useForm } from 'react-hook-form'

import CloseSVG from '../../../../images/close.svg?react'

const validation = {
    title: {
        required: true,
        maxLength: 255
    },
    description: {}
}

export default function Edit({ data, onSubmit, onSecondaryAction, onClose }) {

  const {
      register,
      handleSubmit,
      formState: { errors }
  } = useForm()

  return (
    <div className="popup popup_edit-form">
      <div className="popup__close" onClick={ onClose }>
        <CloseSVG/>
      </div>
      <div className="popup__title">
        Edit Form
      </div>
      <div className="popup__subtitle">
        Enter a form title and description. The title and description are for your reference only and won't be shown on the form when on the website.
      </div>
      <div className="popup__content">
        {
          errors && (
              <span className="input-error">
                { errors?.title?.type === 'required' && 'Form title input is required'}
                { errors?.title?.type === 'maxLength' && 'Form title input exceed 255 characters'}
              </span>
            )
        }
        <div className="required">
          <input
            type="text"
            { ...register('title', validation.title) }
            className="input"
            placeholder="Form title"
            defaultValue={ data.title }
          />
        </div>
        <textarea
          { ...register('description', validation.description) }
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
          Save Changes
        </button>
        <button
          className="btn btn__submit"
          onClick={ onSecondaryAction }
        >
          Edit Form Components
        </button>
      </div>
    </div>
  )
}