import React from 'react'

import { formatValue } from '../../../../../../services/formatValue'

/* A raw base64 image (e.g. a signature drawn on a canvas) is displayed as an
   image rather than as an unreadable string of encoded bytes. Generic on
   purpose: it does not name any particular component, so it applies to any
   field whose value happens to be an image data URI. */
const isImageDataUri = value => 'string' === typeof value && value.startsWith( 'data:image/' )

export default function Regular ({ id, label, value }) {
  return (
    <>
      <div className="response__item">
        <div className="response__item-title">
          { label }
        </div>
      </div>
      <div className="response__item">
        <div className="response__item-text">
          {
            isImageDataUri(value)
              ? <img src={value} alt="" style={{ maxWidth: '100%' }} />
              : (formatValue(value) || <em>empty</em>)
          }
        </div>
      </div>
    </>
  )
}