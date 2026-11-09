import React from 'react'

interface ConfirmationEmailPreviewProps {
  label?: string
  to?: string
}

/** Canvas preview: the action's label and the data tag of the Email field it replies to. */
export default function ConfirmationEmail( { label, to }: ConfirmationEmailPreviewProps ) {
  return (
    <>
      <span className="switch__text">{ label } &nbsp;</span>
      <span className="switch__text-email">{ to ? `#${ to }` : '<empty>' }</span>
    </>
  )
}
