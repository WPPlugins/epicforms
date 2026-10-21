import React, { useEffect, useRef } from 'react'

export default function WixHeight ({ children }) {

  const Wix = window?.Wix

  const container = useRef()

  useEffect(() => {
    if (container?.current?.scrollHeight && container?.current?.offsetHeight) {
      const height = Math.max(container.current.scrollHeight, container.current.offsetHeight)
      Wix?.setHeight && Wix.setHeight(height)
    }
  }, [container?.current?.scrollHeight, container?.current?.offsetHeight])

  return (
    <>

      <div
        ref={ container }
        className="constructor"
      >
        { children }
      </div>
    </>
  )
}