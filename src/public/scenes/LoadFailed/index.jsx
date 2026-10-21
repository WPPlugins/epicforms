import React, { useEffect, useRef } from 'react'
import LogoSVG from '../../images/logo.svg'

export default function LoadFailed ({
  message = 'Oops! Something went wrong, and we couldn\'t load the form. Please refresh the page or try again later.'
}) {
  const stub = useRef()

  useEffect(() => {
    stub.current.style.height = `${window.innerHeight}px`
  })

  return (
    <div ref={ stub }>
      <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
        <span style={{
          color: '#ff0000',
          fontSize: '26px',
          textAlign: 'center'
        }}>
          {message}
        </span>
      </div>
    </div>
  )
}