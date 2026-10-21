import React, { useEffect, useRef } from 'react'
import LogoSVG from '../../images/logo.svg'

export default function Loading ({
  message = 'Please wait while we load the form for you. This won\'t take long!'
}) {
  const stub = useRef()

  useEffect(() => {
    stub.current.style.height = `${window.innerHeight}px`
  })

  return (
    <div ref={ stub }>
      <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
        <span style={{
          color: '#000',
          fontSize: '26px',
          textAlign: 'center'
        }}>
          {message}
        </span>
      </div>
    </div>
  )
}