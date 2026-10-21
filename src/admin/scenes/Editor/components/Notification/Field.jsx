import React from 'react'

export default function Notification({ label, to }) {
  return (
    <>
      <span className="switch__text">{ label } &nbsp;</span>
      <span className="switch__text-email">{ to || '<empty>' }</span>
    </>
  )
}
