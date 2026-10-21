import React from 'react'

import { formatValue } from '../../../../../services/formatValue'

/* Kept in sync with the Response Regular's image detection: a raw base64
   image is unreadable as text, so it gets a short placeholder here instead
   of the full data URI (the full image is shown in the Response detail
   view via the Response Regular). Generic on purpose — no component name. */
const isImageDataUri = value => 'string' === typeof value && value.startsWith( 'data:image/' )

export default function Regular ({ id, field }) {

  const value = isImageDataUri(field.value) ? 'image' : formatValue(field.value)

  return (
    <span key={ `field${id}` }>{ value ? value : '__' }</span>
  )
}