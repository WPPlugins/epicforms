import React from 'react'
import { useDispatch, useSelector } from 'react-redux'
import {
  getFormSelector,
  updateFormTitle,
  updateFormDescription
} from '@epicformbuilder/admin/data'

export default function General() {

  const form = useSelector( getFormSelector )
  const dispatch = useDispatch()

  return (
    <div className="editor-wrapper">
      <section className="constructor form-fields-react-grid">
        <div className="constructor__component-title">
          Form Name
        </div>
        <input
          type="text"
          className="input-default input-default_light"
          value={ form.title }
          onChange={ e => dispatch( updateFormTitle( e.target.value ) )}
        />
        <div className="constructor__component-description">
          The name is for your reference only. The value is not ever displayed to your users.
        </div>

        <br/>

        <div className="constructor__component-title">
          Description
        </div>
        <textarea
          className="input-default input-default_light"
          onChange={ e => dispatch( updateFormDescription( e.target.value ) )}
        >
          { form.description }
        </textarea>
        <div className="constructor__component-description">
           The description is place you could put additional notes to to better understand what the form is for.
        </div>
      </section>
    </div>
  )
}
