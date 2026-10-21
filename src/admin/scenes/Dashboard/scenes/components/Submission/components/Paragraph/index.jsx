import React, { useMemo } from 'react'

/**
 * Plain-text preview of a rich answer.
 *
 * DOMParser builds an inert document with no browsing context, so — unlike
 * assigning `innerHTML` on a detached element — it starts no image loads and
 * fires no `onerror`. The detached element is not a safe way to derive text.
 */
function richPreview ( html ) {
  return new DOMParser().parseFromString( html, 'text/html' ).body.textContent || ''
}

export default function Paragraph ({ id, field }) {

  const value = typeof field?.value === 'string' ? field.value : ''

  // Only a rich answer is markup, and only a rich answer is constrained by
  // wp_kses on the way in — the server skips plain textarea answers on purpose,
  // because they are text and a tag stripper would eat "5 < 6". So a plain
  // answer is untrusted and must reach the DOM as a text node, which React
  // gives us for free. Anything other than an explicit `true` is treated as
  // plain: an answer of unknown kind is the unsanitised case.
  const preview = useMemo(
    () => ( true === field?.showRich ? richPreview( value ) : value ),
    [ value, field?.showRich ],
  )

  return (
    <span key={ `field${id}` }>{ preview ? preview : '__' }</span>
  )
}
