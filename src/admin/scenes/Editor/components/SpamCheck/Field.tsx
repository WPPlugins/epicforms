import React from 'react'

import { serviceName } from './services'
import useSiteSpamCheck, { hasKeys } from './useSiteSpamCheck'

interface SpamCheckPreviewProps {
  label?: string
}

/** Canvas preview: the label, and the site's service or "no keys yet". */
export default function SpamCheck( { label }: SpamCheckPreviewProps ) {
  const site = useSiteSpamCheck()

  return (
    <>
      <span className="switch__text">{ label || 'Spam check' } &nbsp;</span>
      <span className="switch__text-message">{ hasKeys( site ) ? serviceName( site.service ) : 'no keys yet' }</span>
    </>
  )
}
