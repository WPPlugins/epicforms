import React from 'react'
import {format as formatDate} from "date-fns/format";

export default function DateField ({ id, field }) {
  let formattedValue = field.value;

  if (field.value) {
    const dateObj = new Date(field.value);
    if (!isNaN(dateObj)) {
      try {
        formattedValue = formatDate(dateObj, field.format || 'MM/dd/yyyy');
      } catch (e) {
        formattedValue = dateObj.toLocaleDateString();
      }
    }
  }

  return (
    <span key={ `field${id}` }>{ formattedValue || '__' }</span>
  )
}