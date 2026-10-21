import React from 'react'

export default function ProcessingMessage({ label, message }) {
  return (
    <>
      <span className="switch__text">{ label } &nbsp;</span>
      <span className="switch__text-message">{ message }</span>
    </>
  )
}