import React, { useMemo } from 'react'

import { sanitizeHtml } from '@epicformbuilder/common/services/HtmlSanitizer'

export default function FreeText({ label, showLabel, text, hint, showHint }) {

  // Form copy is authored by anyone with edit_posts, so an editor previewing
  // someone else's form is previewing untrusted markup.
  const html = useMemo(() => sanitizeHtml(text), [ text ])

  return (
    <>
      {
        showLabel ? (
          <div className="constructor__component-title">
            { label }
          </div>
        ) : null
      }

      <div className="legal" dangerouslySetInnerHTML={{ __html: html }} />

      {
        showHint ? (
          <div className="constructor__component-description">
            { hint }
          </div>
        ) : null
      }
    </>
  )
}