import React from 'react'
import { useParams } from 'react-router'
import { fetchSubmissions } from '../../../../../../services/api'
import SubmissionsFolder from '../../../components/SubmissionsFolder'

export default function Responses () {

  const { uid } = useParams()

  return (
    <SubmissionsFolder
      key={ uid }
      form={ uid }
      fetchInbox={ ( start, limit ) => fetchSubmissions( uid, start, limit ) }
      emptyInbox={
        <div style={{ textAlign: 'center', padding: '3rem 1rem', color: '#64748b' }}>
          <p style={{ fontSize: 16, margin: 0 }}>No submissions yet. Share your form to start collecting responses.</p>
        </div>
      }
    />
  )
}
