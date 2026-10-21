import React from 'react'
import PPlaneSVG from '../../../../../../images/support.svg?react'
import usePopup from '@epicformbuilder/admin/hooks/Popup/index.js';

export default function Support () {
  const { openPopup } = usePopup()
  return (
    <a
      href="#support" className="navbar__link btn btn__menu-editor"
      onClick={ e => openPopup( { type: 'info', legal: '' } ) }
    >
      <PPlaneSVG/>
    </a>
  )
}
