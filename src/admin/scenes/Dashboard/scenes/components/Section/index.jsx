import React, { useState } from 'react'
import Submission from '../Submission'

/* `actions( submission )` (optional) renders controls beside each row, e.g.
   the spam folder's Not spam / Delete. */
export default function Section ({ index, title, children, actions }) {

  const [checked, setChecked] = useState((0 === index || 1 === index))

  return (
    <div className="tab">
      <input type="checkbox" id={ `chk${index}` } checked={ checked } onChange={ e => setChecked(!checked) }/>
      <label className="tab-label" htmlFor={ `chk${index}` }>{ title }</label>
      <div className="tab-content" style={{ display: checked ? 'block' : 'none' }}>
        {
          children.map((submission, idx) => {
            return <Submission
              key={ `sub${index}_${idx}` }
              title={ submission.form.title }
              uid={ submission.uid }
              fields={ submission.fields }
              blurred={ submission.blurred }
              createdUTC={ submission.createdUTC }
              viewedUTC={ submission.viewedUTC }
              spam={ submission.spam || null }
              actions={ actions ? actions( submission ) : null }
            />
          })
        }
      </div>
    </div>
  )
}
