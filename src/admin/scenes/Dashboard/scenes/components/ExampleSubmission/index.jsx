import React from 'react'

import { exampleFields } from './exampleFields'

/* A response row that exists only on screen: nothing is stored or fetched for
   it. It borrows the Submission row's look, but isn't a link and has no actions. */
export default function ExampleSubmission ({ form }) {

  const fields = exampleFields( form )

  return (
    <div role="group" aria-label="Example response">
      <div className="block submission" style={{ opacity: 0.85 }}>
        <div className="block__item">
          <div className="tab__item tab__item_description">
            <div className="submission__title">
              <span style={{
                display: 'inline-block', marginRight: 8, padding: '1px 8px', borderRadius: 10,
                background: '#e3e8ee', color: '#475569', fontSize: 12, fontWeight: 500,
              }}>Example</span>
              { form ? ( form.title || 'Untitled form' ) : 'Example' }
            </div>
            <div className="submission__contact-info">
              { fields.map( f => <span key={ f.id }>{ f.value }</span> ) }
            </div>
          </div>
        </div>
      </div>
      <p style={{ color: '#64748b', fontSize: 14, margin: '8px 0 0', textAlign: 'center' }}>
        This is what a response will look like.
      </p>
    </div>
  )
}
