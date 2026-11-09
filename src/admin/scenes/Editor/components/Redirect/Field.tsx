import React from 'react'

interface RedirectPreviewProps {
  label?: string
  url?: string
}

/** Canvas preview: the action's label and the address it sends visitors to. */
export default function Redirect( { label, url }: RedirectPreviewProps ) {
  return (
    <>
      <span className="switch__text">{ label } &nbsp;</span>
      <span className="switch__text-message">{ url || '<empty>' }</span>
    </>
  )
}
