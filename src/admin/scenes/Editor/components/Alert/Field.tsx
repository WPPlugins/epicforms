import React from 'react'

import { alertProvider, settingsProblem } from './providers'

interface AlertPreviewProps {
  component?: string
  label?: string
  botToken?: string
  chatId?: string
  webhookUrl?: string
}

/** Canvas preview: the label, and whether it is set up. Never shows the token or the link. */
export default function Alert( props: AlertPreviewProps ) {
  const provider = alertProvider( props.component ?? '' )
  const ready = null === settingsProblem( props )
  const detail = ! ready
    ? 'not set up yet'
    : ( 'Telegram' === props.component ? `chat ${ props.chatId }` : `${ provider?.name ?? '' } webhook` )

  return (
    <>
      <span className="switch__text">{ props.label || `${ provider?.name ?? props.component } alert` } &nbsp;</span>
      <span className="switch__text-message">{ detail }</span>
    </>
  )
}
