import React from 'react'
import { useSelector } from 'react-redux'
import { getSendResultSelector, getSuccessMessageSelector, SUCCEEDED } from '@epicformbuilder/public/data'

/* The server fills in a message's #tags from the stored answers and sends the
   text back with the submission's response; the template shows otherwise. */
export default function SuccessMessage({ id, message = '' }) {

  const result = useSelector( getSendResultSelector )
  const filled = useSelector( getSuccessMessageSelector( id ) )

  return SUCCEEDED === result && (
    <div
      role="status"
      aria-live="polite"
      className="SuccessMessage"
    >
      <span style={ 'string' === typeof filled ? { whiteSpace: 'pre-line' } : undefined }>
        { 'string' === typeof filled ? filled : ( message ?? "Success! We’ve received your form." ) }
      </span>
    </div>
  )
}
