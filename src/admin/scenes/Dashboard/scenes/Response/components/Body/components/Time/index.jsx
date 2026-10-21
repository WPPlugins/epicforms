import React from 'react';
import { format as formatDate } from 'date-fns';

export default function TimeField({ id, label, value, format }) {
  let formattedValue = value;

  if (value) {
    const dateObj = new Date(value);
    if (!isNaN(dateObj.getTime())) {
      try {
        formattedValue = formatDate(dateObj, format || 'HH:mm');
      } catch (e) {
        formattedValue = dateObj.toLocaleTimeString();
      }
    } else {
      formattedValue = <em>invalid time</em>;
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
  );
}