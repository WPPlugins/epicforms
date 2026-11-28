import React, { useEffect, useRef } from 'react'

import type { SpamCheck } from './controller'

const INTERACTIONS = [ 'focusin', 'input', 'pointerdown' ] as const

/**
 * Starts the check when the visitor first focuses, types or taps in the
 * form, and again on a later interaction once a token has expired, so the
 * answer is usually ready by Submit. Returns the cleanup.
 */
export function warmOnInteraction ( form: HTMLElement, spamCheck: Pick<SpamCheck, 'warm'> ): () => void {
  const warm = () => spamCheck.warm()
  INTERACTIONS.forEach( type => form.addEventListener( type, warm, { passive: true } ) )
  return () => INTERACTIONS.forEach( type => form.removeEventListener( type, warm ) )
}

/*
 * Where the Spam check's service renders: off screen, never shown. Mounting
 * it starts loading the service's script; the visitor's first interaction
 * with the form starts the check, so Submit rarely waits. On a multi-step
 * form it is mounted from the start.
 */
export default function SpamCheckHost ( { spamCheck }: { spamCheck: SpamCheck } ) {
  const ref = useRef<HTMLDivElement>( null )

  useEffect( () => {
    if ( ! ref.current ) return
    spamCheck.prepare( ref.current )
    const form = ref.current.closest( 'form' )
    return form ? warmOnInteraction( form, spamCheck ) : undefined
  }, [ spamCheck ] )

  return <div ref={ ref } className="epicforms-spam-check-host" aria-hidden="true"/>
}

/* hCaptcha's terms ask sites that hide its widget to say so in text. */
export function SpamCheckNotice ( { spamCheck }: { spamCheck: SpamCheck } ) {
  if ( 'hcaptcha' !== spamCheck.service ) return null

  return (
    <p className="epicforms-captcha-notice">
      This site is protected by hCaptcha and its{ ' ' }
      <a href="https://www.hcaptcha.com/privacy" target="_blank" rel="noopener noreferrer">Privacy Policy</a>
      { ' and ' }
      <a href="https://www.hcaptcha.com/terms" target="_blank" rel="noopener noreferrer">Terms of Service</a>
      { ' apply.' }
    </p>
  )
}
