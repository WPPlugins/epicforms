import React, { useRef } from 'react'

import QuillEditor from '@epicformbuilder/common/components/QuillEditor'

export default function Paragraph ({ label, showLabel, showRich, hint, showHint }) {

  const quillRef = useRef()

  return (
    <>
      {
        showLabel &&
        <div className="constructor__component-title">
          { label }
        </div>
      }

      {
        showRich
          ? <QuillEditor
              ref={ quillRef }
              className="custom-quill"
              readOnly={ true }
              defaultValue=""
            />
          : <textarea
              className="input-default input-default_light"
            />
      }

      {
        showHint &&
        <div className="constructor__component-description">
          { hint }
        </div>
      }
    </>
  )
}
