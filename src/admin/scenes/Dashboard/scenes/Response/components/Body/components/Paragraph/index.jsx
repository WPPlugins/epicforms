import React, { useMemo } from 'react'

import { sanitizeHtml } from '@epicformbuilder/common/services/HtmlSanitizer'

export default function Paragraph ({ id, label, value, showRich }) {

  // The answer arrives from a public, unauthenticated endpoint and lands in an
  // admin's DOM, so it is untrusted markup no matter what the editor produced.
  const html = useMemo(() => sanitizeHtml(value), [ value ])

  return (
    <>
      <div className="response__item">
        <div className="response__item-title">
          { label }
        </div>
      </div>
      <div className="response__item">
        {
          // A plain textarea answer is text, not markup: render it as a text
          // node so line breaks survive and characters like < are not eaten.
          showRich === false
            ? <div className="response__item-text whitespace-pre-wrap">{ value }</div>
            : <div className="response__item-text" dangerouslySetInnerHTML={{ __html: html }} />
        }
      </div>
    </>
  )
}
