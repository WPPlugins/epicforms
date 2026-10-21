import React from 'react'
import { format as formatDate } from 'date-fns';

export default function DateField ({ id, label, value, format }) {
  let formattedValue = value;

  if (value) {
    const dateObj = new Date(value);
    if (!isNaN(dateObj)) {
      try {
        formattedValue = formatDate(dateObj, format || 'MM/dd/yyyy');
      } catch (e) {
        formattedValue = dateObj.toLocaleDateString();
      }
    } else {
      formattedValue = <em>invalid date</em>;
    }
  }

  return (
    <>
      <div className="response__item">
        <div className="response__item-title">
          { label }
        </div>
      </div>
      <div className="response__item">
        <div className="response__item-text">
            {formattedValue || <em>empty</em>}
        </div>
      </div>
    </>
  )
}