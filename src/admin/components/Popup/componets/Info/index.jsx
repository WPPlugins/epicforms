import React, { useEffect, useState } from 'react'
import ReactMarkdown from 'react-markdown'
import gfm from 'remark-gfm'

import CloseSVG from '../../../../images/close.svg?react'

export default function Info ({ data, onSubmit, onClose }) {

  const map = {
    privacy_policy: '/markdown/privacy-policy.md.json',
    cookie_statement: '/markdown/cookie-statement.md.json',
    terms_of_use: '/markdown/terms-of-use.md.json',
    acceptable_use_policy: '/markdown/acceptable-use-policy.md.json',
  }

  const [content, setContent] = useState({ subject: '', text: '' })

  useEffect(() => {
    fetch(`${process.env.PUBLIC_URL}${map[data.key]}`)
      .then(data => data.json())
      .then(data => {
        setContent(data)
      })
  }, [])

  return (
    <div className="popup popup_templates-builder show-popup">
      <div className="popup__close" onClick={onClose}>
        <CloseSVG/>
      </div>
      <div className="popup__title">
        { content.subject }
      </div>
      <div className="popup__content">
        <ReactMarkdown plugins={[gfm]}>{ content.text }</ReactMarkdown>
        <div className="popup__btn-block">
          <div className="btn btn__popup" onClick={onClose}>
            Close
          </div>
        </div>
      </div>
    </div>
  )
}