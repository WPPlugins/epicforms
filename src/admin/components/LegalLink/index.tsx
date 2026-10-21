import React from 'react'

import usePopup from '../../hooks/Popup'

type LegalLinkProps = {
  href: string
  text: string
}

export default function LegalLink( { text, href }: LegalLinkProps ) {

  return (
    <a
      href={ href }
      className="navbar-footer__link"
      target="_blank"
    >
      { text }
    </a>
  )
}