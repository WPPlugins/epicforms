import React, { useEffect, useRef, useState } from 'react'

import LinkSVG from '../../../../../../images/link.svg?react'

type ShareLinkButtonProps = {
  className: string,
  link: string,
  showLabel?: boolean,
}

export default function ShareLinkButton({ className, link, showLabel }: ShareLinkButtonProps ) {
  const [ copied, setCopied ] = useState( false )
  const timer = useRef<ReturnType<typeof setTimeout> | null>( null )

  useEffect( () => () => {
    if ( timer.current ) {
      clearTimeout( timer.current )
    }
  }, [] )

  const handleClick = ( e: React.MouseEvent<HTMLAnchorElement> ) => {
    e.preventDefault()

    if ( ! navigator.clipboard ) {
      return
    }

    navigator.clipboard.writeText( link ).then( () => {
      setCopied( true )
      if ( timer.current ) {
        clearTimeout( timer.current )
      }
      timer.current = setTimeout( () => setCopied( false ), 2000 )
    } ).catch( () => {} )
  }

  return (
    <a
      href="#copy-link"
      className={ className }
      onClick={ handleClick }
      title="Copy link"
    >
      <LinkSVG/>
      { showLabel && ( copied ? 'Copied' : 'Copy link' ) }
    </a>
  )
}
