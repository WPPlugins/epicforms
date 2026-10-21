import React from 'react'

export default function Progress ({ data }) {
  return (
    <div className="popup">
      <div className="popup__title">
        { data.status }... { data?.progress ? `${ data?.progress }%` : `` }
      </div>
      <div className="popup__subtitle">
        Please, wait while we are working on the task...
      </div>
    </div>
  )
}