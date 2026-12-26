import React, { useMemo } from 'react'
import { useFormContext } from 'react-hook-form'

import { Label, Hint, Error } from '@epicformbuilder/public/form/components'
import { sanitizeHtml } from '@epicformbuilder/common/services/HtmlSanitizer'

/**
 *
 * @param id - Component's UUID
 * @param label
 * @param showLabel
 * @param legal
 * @param confirm - checkbox text
 * @param hint
 * @param showHint
 * @param tag
 * @param required
 * @param errorEmptyData
 * @param form - form UUID
 * @returns {JSX.Element}
 * @constructor
 */
export default function Consent({
  id, label, showLabel, legal, confirm,
  hint, showHint, tag, required, errorEmptyData,
}) {
  const { register, getFieldState, formState } = useFormContext()
  const { invalid, error } = getFieldState( id, formState )

  const rules = {
    required: {
      value: required,
      message: errorEmptyData || 'Input is required',
    },
  }

  // Legal copy is authored by anyone with edit_posts — Contributors included —
  // and renders here for every visitor, so it is not trusted markup.
  const legalHtml = useMemo( () => sanitizeHtml( legal ), [ legal ] )

  // Sanitised input only: assigning innerHTML on a detached element still
  // starts image loads, so `<img src=x onerror=…>` would fire from here.
  function pureText( html ) {
    const el = document.createElement( 'p', {} )
    el.innerHTML = html
    return el.innerText
  }

  return (
    <>
      { showLabel && <Label id={ id } label={ label } required={ required } /> }

      {
        pureText(legalHtml) &&
        <div className="text-sm py-3" dangerouslySetInnerHTML={{ __html: legalHtml }} />
      }

      <label>
        <input
          id={ id }
          { ...register( id, rules ) }
          type="checkbox"
        />
        <span className="text-sm">{ confirm }</span>
      </label>

      { showHint && <Hint hint={ hint } /> }

      { invalid && <Error error={ error?.message } /> }
    </>
  )
}
