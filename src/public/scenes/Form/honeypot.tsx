import React, { forwardRef, useId } from 'react'

/* The spam honeypot: a text input no person sees or reaches, which scripts
   that fill in every field fill in too. It is not registered with
   react-hook-form, so its value is never part of the submission. Only a flag
   travels, as a request header, and the server files a flagged submission in
   the spam folder (the visitor still sees the normal success message).

   Hidden from people three ways: moved off-screen (not display:none, which
   scripts skip), aria-hidden for screen readers, tabindex -1 for keyboards.
   autocomplete="off" plus the password managers' own opt-out attributes keep
   browser and password-manager autofill out of it. */

export const HONEYPOT_HEADER = 'X-Epicforms-Hp'

/* On unless the site switched it off in Settings. A config without the flag
   (older server) keeps it on: the server ignores a header it doesn't know. */
export function honeypotEnabled (): boolean {
  return false !== ( window as any )?.__EPICFORMBUILDER__?.__HONEYPOT__
}

/* Request headers for the honeypot's state: the flag when it was filled in,
   nothing otherwise (a missing or empty honeypot is never spam). */
export function honeypotHeaders ( input: HTMLInputElement | null | undefined ): Record<string, string> {
  return input && '' !== input.value.trim() ? { [ HONEYPOT_HEADER ]: '1' } : {}
}

const offScreen: React.CSSProperties = {
  position: 'absolute',
  left: '-10000px',
  top: 'auto',
  width: '1px',
  height: '1px',
  overflow: 'hidden',
}

export const Honeypot = forwardRef<HTMLInputElement>( function Honeypot ( _props, ref ) {
  const id = `epicforms-hp-${ useId().replace( /[^a-zA-Z0-9_-]/g, '' ) }`

  return (
    <div className="epicforms-hp" aria-hidden="true" style={ offScreen }>
      <label htmlFor={ id }>Website</label>
      <input
        ref={ ref }
        id={ id }
        type="text"
        name="epf_website"
        defaultValue=""
        tabIndex={ -1 }
        autoComplete="off"
        data-1p-ignore="true"
        data-lpignore="true"
        data-bwignore="true"
        data-form-type="other"
      />
    </div>
  )
} )
