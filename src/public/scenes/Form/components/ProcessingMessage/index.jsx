import React from 'react'
import { useSelector } from 'react-redux'
import { getSendingStatusSelector, IN_PROGRESS } from '@epicformbuilder/public/data'

export default function ProcessingMessage({ message = '' }) {

  const status = useSelector( getSendingStatusSelector )

  return IN_PROGRESS === status && (
    <div
      role="status"
      aria-live="polite"
      className="ProcessingMessage"
    >
      <span>{ message ?? "Please wait, the form is being processed..." }</span>
    </div>
  )
}
