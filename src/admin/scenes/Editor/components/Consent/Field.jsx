import React, { useMemo } from 'react'

import { sanitizeHtml } from '@epicformbuilder/common/services/HtmlSanitizer'

export default function Consent({
  id, label, showLabel, legal, confirm,
  hint, showHint, tag, required, errorEmptyData
}) {

  // Legal copy is authored by anyone with edit_posts, so an editor previewing
  // someone else's form is previewing untrusted markup.
  const legalHtml = useMemo(() => sanitizeHtml(legal), [ legal ])

  // Sanitised input only: assigning innerHTML on a detached element still
  // starts image loads, so `<img src=x onerror=…>` would fire from here.
  function pureText(html) {
    const el = document.createElement('p', {})
    el.innerHTML = html
    return el.innerText
  }

  return (
    <>
      {
        showLabel &&
        <div className="constructor__component-title">
          { label }
        </div>
      }

      {
        pureText(legalHtml) &&
        <div className="legal" dangerouslySetInnerHTML={{ __html: legalHtml }} />
      }

      <div key={ id } className="constructor__checkbox-container">
        <input className="custom-checkbox" id={ `checkbox_${id}_1` } type="checkbox" value={ confirm } />
        <label htmlFor={ `checkbox_${id}_1` }>{ confirm }</label>
      </div>

      {
        showHint &&
        <div className="constructor__component-description">
          { hint }
        </div>
      }
    </>
  )
}