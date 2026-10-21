import React from 'react'
import { Link, useResolvedPath } from 'react-router'

import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { isLayoutComponent } from '@epicformbuilder/admin/data/layoutComponents'

import Paragraph from './components/Paragraph'
import Regular from './components/Regular'
import Date from './components/Date'
import Time from './components/Time'
import Badges from './components/Badges'

import { userTime } from '../../../../../services/time'

export default function Submission ({ title, uid, fields, blurred, createdUTC, viewedUTC }) {

  const { pathname } = useResolvedPath('')

  const time = userTime({
    timestamp: createdUTC,
    timezone: window.__EPICFORMBUILDER__.__USER__.settings.timezone,
    format: 'h:mm a'
  })

  const seen = null === viewedUTC ? 'submission__message_new' : ''

  const image = null // process.env.PUBLIC_URL + '/pic1.png'

  const hasFile = Object.values(fields).find(f => PluginsLoader.getEditorPart(f.component)?.Summary && Array.isArray(f.value) && 0 < f.value.length)

  return (
    <Link to={ `/response/${uid}?from=${ pathname }` } className="block__link">
      <div className="block submission">

        <div className="block__item">
          <div className="tab__item">
            <div className={ `submission__message ${seen}` }/>
            { hasFile ? <div className="submission__attach"/> : null }
          </div>
          <div className="tab__item tab__item_image">
            <div className="submission__image">
              <img src={ image } alt=""/>
            </div>
          </div>
          <div className="tab__item tab__item_description" style={{ ...(blurred && { filter: 'blur(4px)' }) }}>
            <div className="submission__title">
              { title }
            </div>
            <div className="submission__contact-info">
              {
                Object.keys(fields).map((id, idx) => {
                  if (fields[id]?.value && !isLayoutComponent(fields[id].component)) {
                    switch (fields[id].component) {
                      case 'Paragraph':
                        return <Paragraph key={ `field${ idx }` } id={ id } field={ fields[id] } />
                      case 'Date':
                        return <Date key={ `field${ idx }` } id={ id } field={ fields[id] } />
                      case 'Time':
                        return <Time key={ `field${ idx }` } id={ id } field={ fields[id] } />
                      default: {
                        const Summary = PluginsLoader.getEditorPart(fields[id].component)?.Summary
                        return Summary
                          ? <Summary key={ `field${ idx }` } id={ id } field={ fields[id] } />
                          : <Regular key={ `field${ idx }` } id={ id } field={ fields[id] } />
                      }
                    }
                  }
                  return null
                })
              }
            </div>
          </div>
        </div>

        <div className="block__item">
          <Badges fields={ fields } />
          <div className="tab__item tab__item_right">
            <div className="submission__time">
              { time }
            </div>
            <div className="tab__arrow-next"/>
          </div>
        </div>
      </div>
    </Link>
  )
}