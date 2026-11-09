import React, { useState } from 'react'

import CloseSVG from '../../../../images/close.svg?react'

import usePopup from '../../../../hooks/Popup'

/* A yes/no question before something that can't be undone. `onConfirm` may
   return a promise; the popup closes once it settles, and shows its error
   message instead if it rejects. */
export default function Confirm () {
  const { popup: { title, description, confirmLabel, cancelLabel, onConfirm }, closePopup } = usePopup<'confirm'>()
  const [ busy, setBusy ] = useState( false )
  const [ error, setError ] = useState( '' )

  const onSubmit = async ( e: React.MouseEvent<HTMLAnchorElement> ) => {
    e.preventDefault()
    if ( busy ) return
    setBusy( true )
    setError( '' )
    try {
      await onConfirm()
      closePopup()
    } catch ( err: any ) {
      setError( err?.message || 'Something went wrong. Please try again.' )
      setBusy( false )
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
      { error && <div className="popup__subtitle" role="alert" style={ { color: '#ef4444' } }>{ error }</div> }
      <div className="popup__content">
        <div className="popup__delete-buttons">
          <a href="#yes" className="btn btn__delete" onClick={ onSubmit } aria-disabled={ busy }>
            { confirmLabel }
          </a>
          <a href="#no" className="btn btn__delete" onClick={ onCancel }>
            { cancelLabel || 'Cancel' }
          </a>
        </div>
      </div>
    </div>
  )
}
