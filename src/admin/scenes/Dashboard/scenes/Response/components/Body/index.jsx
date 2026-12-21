import React from 'react'

import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { isLayoutComponent } from '@epicformbuilder/admin/data/layoutComponents'

import Regular from './components/Regular'
import Date from './components/Date'
import Time from './components/Time'
import Email from './components/Email'
import Consent from './components/Consent'
import Checkbox from './components/Checkbox'
import Paragraph from './components/Paragraph'
import File from './components/File'

export default function Body ({ blurred, fields, response }) {

  const map = {
    Email: (id, params) => <Email key={id} {...params} />,
    Checkbox: (id, params) => <Checkbox key={id} {...params} />,
    Confirm: (id, params) => <Consent key={id} {...params} />,
    Paragraph: (id, params) => <Paragraph key={id} {...params} />,
    Date: (id, params) => <Date key={id} {...params} />,
    Time: (id, params) => <Time key={id} {...params} />,
    File: (id, params) => <File key={id} {...params} />,
  }

  return (
    <div className="ef-entry__answers">
      {
        Object.keys(fields).map(f => {
          const field = fields[f]
          if (isLayoutComponent(field.component)) return null

          const AddonResponse = PluginsLoader.getEditorPart(field.component)?.Response

          return (
            <div key={ `submission_${field.component}_${field.id}` } className="response__row" style={{ ...(blurred && { filter: 'blur(4px)' }) }}>
              {
                map[field.component]
                  ? map[field.component](field.id, field)
                  : AddonResponse
                    ? <AddonResponse key={field.id} response={response} {...field} />
                    : <Regular key={ field.id } { ...field } />
              }
            </div>
          )
        })
      }
    </div>
  )
}