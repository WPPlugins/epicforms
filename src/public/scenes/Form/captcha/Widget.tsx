import React, { useEffect, useReducer, useRef } from 'react'

import { WAIT_MESSAGE, type Captcha } from './controller'

/*
 * Where a Turnstile or hCaptcha widget shows on the form, and the "Please
 * complete the check" prompt while Submit waits for it. reCAPTCHA v3 has no
 * widget (Google shows its own badge); for it this only starts loading the
 * script.
 *
 * Shown from the moment the visitor reaches the last step (a provider can't
 * render into a hidden element), and kept mounted, hidden, if they go back,
 * so the check they completed stays completed.
 */
export default function CaptchaWidget ( { captcha, visible }: { captcha: Captcha, visible: boolean } ) {
  const ref = useRef<HTMLDivElement>( null )
  const [ , rerender ] = useReducer( ( n: number ) => n + 1, 0 )

  useEffect( () => captcha.subscribe( rerender ), [ captcha ] )

  useEffect( () => {
    if ( visible ) captcha.mount( ref.current )
  }, [ visible, captcha ] )

  if ( ! captcha.interactive ) return null

  return (
    <div className="col-span-12 epicforms-captcha" style={ visible ? undefined : { display: 'none' } }>
      <div ref={ ref } className="epicforms-captcha__widget"/>
      { captcha.waiting() &&
        <div className="epicforms-captcha__prompt" role="status" aria-live="polite">{ WAIT_MESSAGE }</div> }
    </div>
  )
}
