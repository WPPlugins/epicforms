import React from 'react'

export const CHECKING_MESSAGE = 'Checking for spam…'

/* Shown while the hidden Spam check runs after Submit, in the place and
   style of the Processing message that follows it. */
export default function CheckingMessage ( { message = '' } ) {
  return (
    <div role="status" aria-live="polite" className="ProcessingMessage epicforms-captcha-checking">
      <span>{ message || CHECKING_MESSAGE }</span>
    </div>
  )
}
