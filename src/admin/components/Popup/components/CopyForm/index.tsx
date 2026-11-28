import React, { useState } from 'react'
import { useForm } from 'react-hook-form'

import CloseSVG from '../../../../images/close.svg?react'

import usePopup from '../../../../hooks/Popup'
import { duplicateForm } from '../../../../services/api'
import {FormType} from "../../../../contexts/FormsList";

const validation = {
  title: {
    required: true,
    maxLength: 255
  },
  description: {}
}

export default function CopyForm() {

  const { popup: { uid, title, description, onSuccess }, closePopup } = usePopup<'copy-form'>()

  const newTitle = title + ' (copy)'

  const {
    register,
    handleSubmit,
    formState: { errors }
  } = useForm()
  const [ refused, setRefused ] = useState( '' )

  const onSubmit = ( data: any ) => {
    setRefused( '' )
    ;(duplicateForm(uid, data) as Promise<FormType[]>)
        .then(forms => {
          forms.forEach( form => {
            onSuccess( form )
          })
          closePopup()
        })
        .catch( ( error: Error ) => setRefused( error.message ) )
  }

  return (
      <div className="popup popup_edit-form">
        <div className="popup__close" onClick={ closePopup }>
          <CloseSVG/>
        </div>
        <div className="popup__title">
          Duplicate Form
        </div>
        <div className="popup__subtitle">
          Please, enter new form title and description below
        </div>
        <div className="popup__content">
          {
            errors && (
              <span className="input-error">
                {errors?.title?.type === 'required' && 'Form title input is required'}
                {errors?.title?.type === 'maxLength' && 'Form title input exceed 255 characters'}
              </span>
            )
          }
          <div className="required">
            <input
                type="text"
                { ...register( 'title', validation.title ) }
                className="input"
                placeholder="Form title"
                defaultValue={ newTitle }
            />
          </div>
          <textarea
              { ...register( 'description', validation.description ) }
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
            Duplicate
          </button>
          { refused && <div className="popup__subtitle" role="alert" style={ { color: '#ef4444' } }>{ refused }</div> }
        </div>
      </div>
  )
}
