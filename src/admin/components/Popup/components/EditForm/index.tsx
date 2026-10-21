import React from 'react'
import { useNavigate } from 'react-router'
import { useForm } from 'react-hook-form'

import CloseSVG from '../../../../images/close.svg?react'

import usePopup from '@epicformbuilder/admin/hooks/Popup'
import { updateFormPartName } from '../../../../services/api'

const validation = {
  title: {
    required: true,
    maxLength: 255
  },
  description: {}
}

export default function EditForm() {

  const navigate = useNavigate()

  const { popup: { uid, title, description, onSuccess }, closePopup } = usePopup<'edit-form'>()

  const {
    register,
    handleSubmit,
    formState: { errors }
  } = useForm()

  const onSubmit = ( data: any ) => {
    updateFormPartName(uid, data)
      .then((json: { result: boolean }) => {
        if ( json.result ) {
          onSuccess( uid, data.title, data.description )
          closePopup()
        } else {
          console.log( 'Error popup' )
        }
      })
  }

  const onRedirect = ( e: React.MouseEvent<HTMLButtonElement> ) => {
    e.preventDefault()
    closePopup()
    navigate( `/editor/${ uid }/fields` )
  }

  return (
      <div className="popup popup_edit-form">
        <div className="popup__close" onClick={ closePopup }>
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
                defaultValue={ title }
            />
          </div>
          <textarea
              { ...register('description', validation.description) }
              rows={ 10 }
              cols={ 30 }
              className="textarea"
              placeholder="Form description"
              defaultValue={ description }
          />
          <button
              className="btn btn__submit btn__submit_green"
              onClick={ handleSubmit( onSubmit ) }
          >
            Save Changes
          </button>
          <button
              className="btn btn__submit"
              onClick={ onRedirect }
          >
            Edit Form Components
          </button>
        </div>
      </div>
  )
}
