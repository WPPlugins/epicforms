import React from 'react'

import CloseSVG from '../../../../images/close.svg?react'

import usePopup from '../../../../hooks/Popup'
import {deleteForm, deleteSubmission} from '../../../../services/api'
import { Popups } from '../../../../contexts/Popup/types'

type DeleteProps = {
  title: string;
  description: string;
}

export default function Delete<T extends Popups>( { title, description }: DeleteProps ) {

  const { popup: { type, uid, onSuccess }, closePopup } = usePopup<T>()

  const onSubmit = async ( e: React.MouseEvent<HTMLAnchorElement> ) => {
    e.preventDefault()

    let response
    if ( 'delete-form' === type ) {
      response = await deleteForm( uid )
    } else if ( 'delete-submission' === type ) {
      response = await deleteSubmission( uid )
    }

    if ( response.result) {
      onSuccess( uid )
      closePopup()
    } else {
      console.log( 'Error popup' )
    }
  }

  const onCancel = ( e: React.MouseEvent<HTMLAnchorElement> ) => {
    e.preventDefault()
    closePopup()
  }

  return (
      <div className="popup">
        <div className="popup__close" onClick={ closePopup }>
          <CloseSVG/>
        </div>
        <div className="popup__title">
          { title }
        </div>
        <div className="popup__subtitle">
          { description }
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
                onClick={ onCancel }
            >
              No, I keep
            </a>
          </div>
        </div>
      </div>
  )
}
