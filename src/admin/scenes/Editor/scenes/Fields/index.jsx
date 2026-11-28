import React from 'react'

import Form from './components/Form'

/* The form on the Fields tab. The fields to add are listed on the left, and
   the right-hand panel outlines the form while nothing is selected. */
export default function Fields() {
  return (
    <div className="editor-wrapper">
      <Form cols={ 12 }/>
    </div>
  )
}
