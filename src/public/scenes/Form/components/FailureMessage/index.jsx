import React from 'react'
import { useSelector } from 'react-redux'
import { FAILED, getSendResultSelector, getSendErrorMessageSelector } from '@epicformbuilder/public/data'

export default function FailureMessage({ message = '' }) {

  const result = useSelector( getSendResultSelector )
  /* What the server actually rejected the submission for (an expired token,
     a deleted form, an addon veto's own visitor-safe text) takes priority
     over the form owner's static configured message, since it is the only
     one that explains this particular failure. */
  const serverMessage = useSelector( getSendErrorMessageSelector )

  return FAILED === result && (
    <div
      role="alert"
      aria-live="assertive"
      className="FailureMessage"
    >
      <span>{ serverMessage || message || "There was a problem sending your form. Please try again." }</span>
    </div>
  )
}
