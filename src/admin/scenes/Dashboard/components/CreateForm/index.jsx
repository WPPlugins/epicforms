import React from 'react'

import PlusSVG from '../../../../images/plus.svg?react'

import usePopup from '../../../../hooks/Popup'

export default function({ className, label = 'Create Form' }) {

  const { openPopup } = usePopup()

  return (
    <button className={ className } onClick={ (e) => openPopup( { type: 'create-form' }) }>
      <span><PlusSVG/> { label }</span>
    </button>
  )
}
