import React from 'react'
import PPlaneSVG from '../../../../images/support.svg?react'
import usePopup from '@epicformbuilder/admin/hooks/Popup'

export default function Support () {
  const { openPopup } = usePopup()
  return (
    <a
      href="#support"
      className="navbar__link navbar__link_icon navbar__link_support"
      onClick={ e => openPopup( { type: 'info', legal: '' } ) }
    >
      <PPlaneSVG/>
      <span>Support</span>
    </a>
  )
}
