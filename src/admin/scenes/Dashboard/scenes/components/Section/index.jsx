import React from 'react'
import Submission from '../Submission'
import { dayHeading } from '../SubmissionsFolder/days'

/* One day of entries: its heading and one row per entry. `actions(
   submission )` (optional) renders controls beside each row, e.g. the spam
   folder's Not spam / Delete. */
export default function Section ( { title, children, actions, showFormName = false } ) {
  return (
    <div className="ef-day-group">
      <div className="ef-day">{ dayHeading( title, children.length ) }</div>
      { children.map( submission => (
        <Submission
          key={ submission.uid }
          title={ submission.form?.deleted ? '' : submission.form?.title }
          uid={ submission.uid }
          fields={ submission.fields }
          blurred={ submission.blurred }
          createdUTC={ submission.createdUTC }
          viewedUTC={ submission.viewedUTC }
          spam={ submission.spam || null }
          showFormName={ showFormName }
          actions={ actions ? actions( submission ) : null }
        />
      ) ) }
    </div>
  )
}
