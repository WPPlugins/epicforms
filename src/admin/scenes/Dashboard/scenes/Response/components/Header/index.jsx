import React from 'react'
import { userTime } from '../../../../../../services/time'

export default function Header ({ response }) {

  const field = Object.values(response.fields).find(field => 'FullName' === field.component)
  const name = field ? field.value : ''

  const date = userTime({
    timestamp: response.createdUTC,
    timezone: window.__EPICFORMBUILDER__.__USER__.settings.timezone,
    format: 'dd MMM, yyyy'
  })

  const time = userTime({
    timestamp: response.createdUTC,
    timezone: window.__EPICFORMBUILDER__.__USER__.settings.timezone,
    format: 'HH:mm'
  })

  return (
    <div className="block">
      <div className="title-page__section">
        <div className="title-page__item">
          <div className="top-title">
            { name }
          </div>
          <div className="response__contact-info">
            <span>Submission from { date }</span>
            <span>{ time }</span>
          </div>
        </div>
        <div className="title-page__item">
          <div className="btn btn__green">{/*show*/}
            free
          </div>
        </div>
      </div>
    </div>
  )
}