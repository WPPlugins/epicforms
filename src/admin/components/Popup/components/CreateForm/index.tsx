import React, { useState } from 'react'
import { useNavigate } from 'react-router'
import { useForm } from 'react-hook-form'

import usePopup from '../../../../hooks/Popup'
import CloseSVG from '../../../../images/close.svg?react'

import { createForm } from '../../../../services/api'

const validation = {
  name: {
    required: true,
    maxLength: 255
  },
  description: {}
}

export default function() {
  const { closePopup, popup } = usePopup()
  const navigate = useNavigate()

  const {
    register,
    handleSubmit,
    formState: { errors }
  } = useForm()
  const [ refused, setRefused ] = useState( '' )

  const onSubmit = ( data: any) => {
    const { name, description } = data as { name: string, description: string }
    setRefused( '' )
    createForm( name, description, popup.alias )
      .then( result => {
        closePopup()
        navigate( `/editor/${ result.uid }/fields` )
      })
      .catch( ( error: Error ) => setRefused( error.message ) )
  }

  return (
      <div className="popup popup_create-form">
        <div className="popup__close" onClick={ closePopup }>
          <CloseSVG />
        </div>
        <div className="popup__title">
          Create {popup.title || 'Form'}
        </div>
        <div className="popup__subtitle">
            Please enter a name and description for the form.<br/>These are for your reference only and will not be visible on the live website.
        </div>
        <div className="popup__content">
          {
              errors && (
                <span className="input-error">
                  { errors?.name?.type === 'required' && 'Form name input is required' }
                  { errors?.name?.type === 'maxLength' && 'Form name input exceed 255 characters' }
                </span>
              )
          }
          <div className="required">
            <input
                {...register('name', validation.name)}
                className="input"
                type="text"
                placeholder="Form name"
            />
          </div>
          <textarea
              {...register('description', validation.description)}
              className="textarea"
              cols={ 30 }
              rows={ 10 }
              placeholder="Description..."
          />
          <button
              className="btn btn__submit btn_full-width"
              onClick={ handleSubmit( onSubmit ) }
          >
            Create Form
          </button>
          { refused && <div className="popup__subtitle" role="alert" style={ { color: '#ef4444' } }>{ refused }</div> }
        </div>
      </div>
  )
}
