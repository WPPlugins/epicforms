import React from 'react'

import { captchaProvider } from './providers'

interface CaptchaPreviewProps {
  component?: string
  label?: string
  siteKey?: string
  threshold?: number | string
}

/** Canvas preview: the label, and whether the keys are in (plus reCAPTCHA's threshold). */
export default function Captcha( { component = '', label, siteKey, threshold }: CaptchaPreviewProps ) {
  const name = captchaProvider( component )?.name ?? component
  const detail = 'ReCaptchaV3' === component
    ? Number( threshold ?? 0.5 ).toFixed( 1 )
    : ( siteKey ? name : 'no keys yet' )

  return (
    <>
      <span className="switch__text">{ label || name } &nbsp;</span>
      <span className="switch__text-message">{ detail }</span>
    </>
  )
}
