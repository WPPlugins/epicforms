import React, { useEffect, useState } from 'react'
import DatePicker from 'react-datepicker'

import 'react-datepicker/dist/react-datepicker.css'

export default function DateField ({
  id, label, showLabel, placeholder, format, hint, showHint,
  tag, required, errorEmptyData,
}) {

  const [startDate, setStartDate] = useState(null);

  useEffect(() => {
    setStartDate(placeholder ? null : new Date())
  }, [placeholder])

  return (
    <>
      {
        showLabel &&
          <div className="constructor__component-title">
            { label }
          </div>
      }

      <DatePicker
        className="input-default input-default_light"
        placeholderText={ placeholder }
        dateFormat={ format || 'MM/dd/yyyy' }
        selected={ startDate }
        onChange={date => setStartDate(date)}
      />

      {
        showHint &&
          <div className="constructor__component-description">
            { hint }
          </div>
      }
    </>
  )
}
