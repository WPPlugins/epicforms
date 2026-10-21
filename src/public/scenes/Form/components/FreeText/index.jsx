import React, { useMemo } from 'react'

import { Hint, Label } from '@epicformbuilder/public/form/components';
import { sanitizeHtml } from '@epicformbuilder/common/services/HtmlSanitizer'

export default function FreeText({ id, label, showLabel, text, hint, showHint }) {

  // Form copy is authored by anyone with edit_posts — Contributors included —
  // and renders here for every visitor, so it is not trusted markup.
  const html = useMemo(() => sanitizeHtml(text), [ text ])

  return (
    <>
      {/* FreeText is display-only (no form control), so its caption can't
          associate with an input via htmlFor — render it as a plain caption. */}
      { showLabel && <Label id={ id } label={ label } group /> }

      <div className="text-sm py-3" dangerouslySetInnerHTML={{ __html: html }} />

      { showHint && <Hint hint={ hint }/> }
    </>
  )
}
