import React from 'react'

import CloseSVG from '../../../../images/close.svg?react'

export default function Delete ({ title, description, onSubmit, onClose }) {
  return (
    <div className="popup">
      <div className="popup__close" onClick={onClose}>
        <CloseSVG/>
      </div>
      <div className="popup__title">
        { title || 'Delete' }
      </div>
      <div className="popup__subtitle">
        { description || 'Are you sure you want to delete it permanently?' }
      </div>
      <div className="popup__content">
        <div className="popup__delete-buttons">
          <a
            href="#yes"
            className="btn btn__delete"
            onClick={ onSubmit }
          >
            Yes, Delete
          </a>
          <a
            href="#no"
            className="btn btn__delete"
            onClick={ onClose }
          >
            No, I keep
          </a>
        </div>
      </div>
    </div>
  )
}
