import React from 'react'

/**
 * Stands in for a form that takes no entries right now (not open yet, closed,
 * a limit reached). No disabled button, no blurred form: just the message.
 *
 * - Live: the message, with the owner's note in a smaller line below.
 * - `preview` (block editor, Elementor editor): the form renders as usual, so
 *   this is only a small note above it.
 */
export default function Closed ({ closed, preview = false }) {
  if ( preview ) {
    return closed?.note
      ? <div className="epicforms-closed-note">{ closed.note }</div>
      : null
  }

  return (
    <div className="epicforms-closed" role="status">
      <p className="epicforms-closed-message">{ closed.message }</p>
      { closed.note && <p className="epicforms-closed-note">{ closed.note }</p> }
    </div>
  )
}
