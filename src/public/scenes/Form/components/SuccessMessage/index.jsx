import React from 'react'
import { useSelector } from 'react-redux'
import { getSendResultSelector, SUCCEEDED } from '@epicformbuilder/public/data'

export default function SuccessMessage({ message = '' }) {

  const result = useSelector( getSendResultSelector )

  return SUCCEEDED === result && (
    <div
      role="status"
      aria-live="polite"
      className="SuccessMessage"
    >
      <span>{ message ?? "Success! We’ve received your form." }</span>
    </div>
  )
}
