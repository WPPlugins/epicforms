import React from 'react'
import { __ } from '@wordpress/i18n'

import { exampleFields } from './exampleFields'

/* A response row that exists only on screen: nothing is stored or fetched for
   it. It is drawn like an entry row, greyed, but isn't a link and has no actions. */
export default function ExampleSubmission ({ form }) {

  const fields = exampleFields( form )

  return (
    <div role="group" aria-label={ __( 'Example response', 'epicforms' ) }>
      <div className="ef-row ef-row--example">
        <div className="ef-row__link">
          <span className="ef-row__dot" aria-hidden="true"/>
          <span className="ef-row__form">
            <span className="ef-row__tag">{ __( 'Example', 'epicforms' ) }</span>
            { form ? ( form.title || __( 'Untitled form', 'epicforms' ) ) : null }
          </span>
          <span className="ef-row__body">
            <span className="ef-row__summary">
              { fields.map( ( f, i ) => (
                <React.Fragment key={ f.id }>
                  { 0 < i && <span className="ef-row__sep"> · </span> }
                  <span>{ f.value }</span>
                </React.Fragment>
              ) ) }
            </span>
          </span>
          <span className="ef-row__meta"/>
          <span className="ef-row__time"/>
          <span className="ef-row__arrow" aria-hidden="true"/>
        </div>
      </div>
      <p className="ef-row__caption">
        { __( 'This is what a response will look like.', 'epicforms' ) }
      </p>
    </div>
  )
}
