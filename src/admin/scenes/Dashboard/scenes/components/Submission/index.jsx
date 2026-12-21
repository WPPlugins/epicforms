import React from 'react'
import { __ } from '@wordpress/i18n'
import { Link, useResolvedPath } from 'react-router'

import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { isLayoutComponent } from '@epicformbuilder/admin/data/layoutComponents'

import Paragraph from './components/Paragraph'
import Regular from './components/Regular'
import Date from './components/Date'
import Time from './components/Time'
import Badges from './components/Badges'
import File from './components/File'

import { userTime } from '../../../../../services/time'
import { spamReasonLabel } from '../SubmissionsFolder/spam'

/* One entry on one line, the whole line a link to the entry. `spam` is the
   entry's spam state (null in the inbox): its reason shows under the
   summary. `actions` sit beside the row, outside its link. The row's classes
   (`.ef-row`, `.ef-row__*`, `.ef-row--unread`) are a public contract, see
   docs/hooks.md "allForms". */
export default function Submission ({ title, uid, fields, blurred, createdUTC, viewedUTC, spam = null, actions = null, showFormName = false }) {

  const { pathname } = useResolvedPath('')

  const time = userTime({
    timestamp: createdUTC,
    timezone: window.__EPICFORMBUILDER__.__USER__.settings.timezone,
    format: 'h:mm a'
  })

  const unread = null === viewedUTC

  const hasFile = Object.values(fields).find(f => ( 'File' === f.component || PluginsLoader.getEditorPart(f.component)?.Summary ) && Array.isArray(f.value) && 0 < f.value.length)

  const parts = Object.keys(fields).map((id, idx) => {
    if (!fields[id]?.value || isLayoutComponent(fields[id].component)) {
      return null
    }
    switch (fields[id].component) {
      case 'Paragraph':
        return <Paragraph key={ `field${ idx }` } id={ id } field={ fields[id] } />
      case 'Date':
        return <Date key={ `field${ idx }` } id={ id } field={ fields[id] } />
      case 'Time':
        return <Time key={ `field${ idx }` } id={ id } field={ fields[id] } />
      case 'File':
        return <File key={ `field${ idx }` } id={ id } field={ fields[id] } />
      default: {
        const Summary = PluginsLoader.getEditorPart(fields[id].component)?.Summary
        return Summary
          ? <Summary key={ `field${ idx }` } id={ id } field={ fields[id] } />
          : <Regular key={ `field${ idx }` } id={ id } field={ fields[id] } />
      }
    }
  }).filter(Boolean)

  const classes = [ 'ef-row' ]
  if ( unread ) classes.push( 'ef-row--unread' )
  if ( ! showFormName ) classes.push( 'ef-row--noform' )
  if ( actions ) classes.push( 'ef-row--with-actions' )

  return (
    <div className={ classes.join( ' ' ) }>
      <Link to={ `/response/${uid}?from=${ pathname }` } className="ef-row__link">
        <span className="ef-row__dot" aria-hidden="true"/>
        { unread && <span className="screen-reader-text">{ __( 'Unread', 'epicforms' ) }</span> }
        { showFormName && <span className="ef-row__form">{ title || __( 'Deleted form', 'epicforms' ) }</span> }
        <span className="ef-row__body">
          <span className="ef-row__summary" style={{ ...(blurred && { filter: 'blur(4px)' }) }}>
            { parts.map( ( part, i ) => (
              <React.Fragment key={ i }>
                { 0 < i && <span className="ef-row__sep"> · </span> }
                { part }
              </React.Fragment>
            ) ) }
          </span>
          { spam &&
            <span className="ef-row__reason">
              { spamReasonLabel( spam.reason ) }
              { spam.filesKept ? ' · ' + __( 'Files couldn\'t be removed', 'epicforms' ) : '' }
            </span> }
        </span>
        <span className="ef-row__meta">
          <Badges fields={ fields } />
          { hasFile ? <span className="ef-row__clip" role="img" aria-label={ __( 'Has a file', 'epicforms' ) }/> : null }
        </span>
        <span className="ef-row__time">{ time }</span>
        <span className="ef-row__arrow" aria-hidden="true"/>
      </Link>
      { actions && <div className="ef-row__actions">{ actions }</div> }
    </div>
  )
}
