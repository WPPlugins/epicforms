import React, {useEffect, useState} from 'react'
import gfm from 'remark-gfm'
import Markdown from 'react-markdown'

import CloseSVG from '../../../../images/close.svg?react'

import usePopup from '@epicformbuilder/admin/hooks/Popup'

const map = {
  privacy_policy: '/markdown/privacy-policy.md.json',
  cookie_statement: '/markdown/cookie-statement.md.json',
  terms_of_use: '/markdown/terms-of-use.md.json',
  acceptable_use_policy: '/markdown/acceptable-use-policy.md.json',
}

export default function() {

  const { closePopup } = usePopup<'info'>()
  const [content, setContent] = useState({ subject: '', text: '' })

  useEffect(() => {
    fetch(`${process.env.PUBLIC_URL}${map['privacy_policy']}`)
      .then(data => data.json())
      .then(data => {
        setContent(data)
      })
  }, [])

  return (
    <div className="popup popup_templates-builder show-popup">
      <div className="popup__close" onClick={ closePopup }>
        <CloseSVG/>
      </div>
      <div className="popup__title">
        {content.subject}
      </div>
      <div className="popup__content">
        <Markdown remarkPlugins={[gfm]}>{content.text}</Markdown>
        <div className="popup__btn-block">
          <div className="btn btn__popup" onClick={ closePopup }>
            Close
          </div>
        </div>
      </div>
    </div>
  )
}
