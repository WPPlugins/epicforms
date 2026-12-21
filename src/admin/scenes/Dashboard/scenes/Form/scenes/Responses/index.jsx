import React from 'react'
import { useOutletContext, useParams } from 'react-router'
import { fetchSubmissions } from '../../../../../../services/api'
import SubmissionsFolder from '../../../components/SubmissionsFolder'
import ExampleSubmission from '../../../components/ExampleSubmission'

export default function Responses () {

  const { uid } = useParams()
  const { form } = useOutletContext() ?? {}

  return (
    <SubmissionsFolder
      key={ uid }
      form={ uid }
      showFormName={ false }
      fetchInbox={ ( start, limit ) => fetchSubmissions( uid, start, limit ) }
      emptyInbox={ <ExampleSubmission form={ form } /> }
    />
  )
}
