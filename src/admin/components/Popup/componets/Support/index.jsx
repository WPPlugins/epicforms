import React from 'react'

import CloseSVG from '../../../../images/close.svg?react'

import { useForm } from 'react-hook-form'

export default function Support ({ onSupport, onClose }) {

  const { register, handleSubmit, errors } = useForm({
    validateCriteriaMode: 'all'
  })

  const validation = {
    name: {
      required: true,
    },
    email: {
      required: true,
      pattern: /[a-z0-9!#$%&'*+/=?^_`{|}~-]+(?:\.[a-z0-9!#$%&'*+/=?^_`{|}~-]+)*@(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]*[a-z0-9])?/i
    },
    message: {
      required: true,
    }
  }

  function submitHandler(data) {
    console.log(data)
    onClose()
  }

  return (
    <div className="popup popup_support">
      <div className="popup__close" onClick={onClose}>
        <CloseSVG/>
      </div>
      <div className="popup__title">
        Write us for support
      </div>
      <div className="popup__subtitle">
        Lorem ipsum dolor sit amet, consectetuer adipiscing elit.<br/>
        Aenean commodo ligula eget dolor. Aenean massa
      </div>
      <div className="popup__content">
        <form>
          {/*<span className="input-error">
            {errors.name?.type === 'required' && 'Name input is required'}
          </span>*/}
          <span className="required">
            <input
              name="name"
              ref={register(validation.name)}
              className="input"
              type="text"
              placeholder="Your name"
            />
          </span>
          {/*<span className="input-error">
            {errors.email?.type === 'required' && 'Email input is required'}
            {errors.email?.type === 'pattern' && 'Email address is invalid'}
          </span>*/}
          <span className="required">
            <input
              name="email"
              ref={register(validation.email)}
              className="input"
              type="email"
              placeholder="Email"
            />
          </span>
          <div className="custom__select support__select">
            <select>
              <option value="">Choose a problem</option>
              <option value="">Choose a problem</option>
              <option value="">Choose a problem</option>
              <option value="">Choose a problem</option>
              <option value="">Choose a problem</option>
              <option value="">Choose a problem</option>
              <option value="">Choose a problem</option>
              <option value="">Choose a problem</option>
              <option value="">Choose a problem</option>
              <option value="">Choose a problem</option>
              <option value="">Choose a problem</option>
              <option value="">Choose a problem</option>
            </select>
          </div>
          {/*<span className="input-error">
            {errors.message?.type === 'required' && 'Message input is required'}
          </span>*/}
          <div className="required">
            <textarea
              name="message"
              ref={register(validation.message)}
              className="textarea"
              cols="30"
              rows="10"
              placeholder="Message..."
            />
          </div>
          <button
            className="btn btn__submit"
            onClick={ handleSubmit(submitHandler) }
          >
            Send Message
          </button>
        </form>
      </div>
    </div>
  )
}