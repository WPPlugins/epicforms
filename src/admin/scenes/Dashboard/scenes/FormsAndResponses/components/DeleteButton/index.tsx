import React from 'react'

import TrashSVG from '../../../../../../images/trash.svg?react'

import usePopup from '../../../../../../hooks/Popup'

type DeleteButtonProps = {
  uid: string,
  className: string,
  onSuccess: (uid: string ) => void
}

export default function DeleteButton( { className, uid, onSuccess }: DeleteButtonProps ) {
  const { openPopup } = usePopup()

  const handleClick = ( e: React.MouseEvent<HTMLAnchorElement>) => {
    e.preventDefault()
    openPopup({
      type: 'delete-form',
      uid,
      onSuccess
    })
  }

  return (
    <a
      href="#trash"
      className={ className }
      onClick={ handleClick }
    >
      <TrashSVG/>
    </a>
  )
}