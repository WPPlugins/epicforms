import React, { useState } from 'react'
import { Navigate, useLocation } from 'react-router'
import { useForm } from 'react-hook-form'

import CloseSVG from '../../../../images/close.svg?react'

import Preloader from '../../../preloaders/Pulse'

const validation = {
  name: {
    required: true,
    maxLength: 255
  },
  description: {}
}

export default function Create ({ onSubmit, onClose }) {

  const { pathname } = useLocation()
  const url = pathname

  const {
    register,
    handleSubmit,
    formState: { errors }
  } = useForm()

  const [data, setData] = useState({
    preloader: false,
    uid: 'new'
  })

  const submitHandler = data => {
    onSubmit(data)
      .then(res => {
        setData({
          preloader: false,
          uid: res.uid
        })
        onClose()
      })
  }

  return (
    <>
      {
        'new' !== data.uid
          ? <Navigate to={`/editor/${ data.uid }/fields?from=${ url }`}/>
          : null
      }
      <div className="popup popup_create-form">
        <div className="popup__close" onClick={ onClose }>
          <CloseSVG/>
        </div>
        <div className="popup__title">
          Create Form
        </div>
        <div className="popup__subtitle">
          Enter a form name and description. The name and
          description are for your reference only and won't be shown
          on the form when on the website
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
              { ...register('name', validation.name) }
              className="input"
              type="text"
              placeholder="Form name"
            />
          </div>
          <textarea
            { ...register('description', validation.description) }
            className="textarea"
            cols="30"
            rows="10"
            placeholder="Description..."
          />
          <button
            className="btn btn__submit btn_full-width"
            onClick={ handleSubmit(submitHandler) }
          >
            { data.preloader ? <Preloader/> : null }
            Create Form
          </button>
        </div>
      </div>
    </>
  )
}