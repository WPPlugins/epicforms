import React from 'react'

/**
 *
 * @param string id
 * @param string label
 * @param bool general - either to show form general status message or not (suitable for elements which are used to submit the form, e.g. Submit or an add-on payment field)
 * @param string errorEmptyData
 * @param string errorWrongData
 * @returns {JSX.Element}
 * @constructor
 */
export default function Label ({ id, label, group, general, errorEmptyData, errorWrongData }) {
  // Group fields (radio/checkbox) have many inputs sharing one field name, so the
  // caption can't associate with a single control via htmlFor — a for pointing at
  // the shared name (not an id) triggers browser autofill/accessibility warnings.
  // The group container carries role + aria-label instead (see Radio/Checkbox).
  if ( group ) {
    return (
        <span className="epicforms-label block font-medium mb-2">
          { label }
        </span>
    )
  }

  return (
      <label
          htmlFor={ id }
          className="epicforms-label block font-medium mb-2"
      >
        { label }
      </label>
  )
}
