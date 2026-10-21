import React from 'react'

import EmbedSVG from '../../../../../../images/embed.svg?react'

import usePopup from '../../../../../../hooks/Popup'

type EmbedButtonProps = {
  className: string,
  uid: string,
  published: boolean,
  showLabel?: boolean,
}

export default function EmbedButton({ className, uid, published, showLabel }: EmbedButtonProps ) {
  const { openPopup } = usePopup()

  const handleClick = ( e: React.MouseEvent<HTMLAnchorElement>) => {
    e.preventDefault()
    openPopup({ type: 'embed-form', uid, published })
  }

  return (
    <a
      href="#embed"
      className={ className }
      onClick={ handleClick }
      title="Embed form"
    >
      <EmbedSVG/>
      { showLabel && 'Embed' }
    </a>
  )
}
