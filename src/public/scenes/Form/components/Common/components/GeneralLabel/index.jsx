import React from 'react'

/**
 *
 * @param string id
 * @param bool show
 * @param string label
 * @param bool general - either to show form general status message or not (suitable for elements which are used to submit the form, e.g. Submit or an add-on payment field)
 * @param string errorEmptyData
 * @param string errorWrongData
 * @returns {JSX.Element}
 * @constructor
 */
export default function GeneralLabel ({ id, show, label }) {
  return (
    <label
      htmlFor={ id }
    >
      { show && label }
    </label>
  )
}
