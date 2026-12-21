import React, { useEffect, useState } from 'react'
import { Navigate, useParams } from 'react-router'

import { fetchSubmission } from '../../../../services/api'
import Header from './components/Header'
import Body from './components/Body'
import ActionLog from './components/ActionLog'
import Preloader from '../../../../components/preloaders/Pulse2'
import useBackLocation from '@epicformbuilder/admin/hooks/BackLocation'
import { Panel, PanelHead } from '../../../../components/Kit'
import './response.scss'

export default function Response () {

  const { uid } = useParams()
  const { from } = useBackLocation()

  const [data, setData] = useState(
    {
      preloader: true,
      redirect: false,
      form: {
        title: '<empty title>'
      },
      fields: [],
      createdUTC: null
    }
  )

  useEffect(() => {
    fetchSubmission(uid)
      .then(response => setData(
        {
          uid: uid,
          preloader: false,
          redirect: false,
          form: {
            title: response.form.title
          },
          fields: response.fields,
          blurred: response.blurred,
          createdUTC: response.createdUTC,
          spam: response.spam || null,
          unchecked: response.unchecked || null,
          canMarkSpam: true === response.canMarkSpam,
          actionLog: response.actionLog || null,
          submittedBy: response.submittedBy || null,
          overLimit: true === response.overLimit,
          overLimitPaid: true === response.overLimitPaid,
        })
      )
  }, [uid])

  /* Mark as spam / Not spam changed the entry's folder, and with it what its
     emails show (Not spam sends them; Resend waits while it is spam). */
  const handleSpamChange = change => {
    setData(current => ({ ...current, ...change }))
    fetchSubmission(uid)
      .then(response => setData(current => ({ ...current, actionLog: response.actionLog || null })))
      .catch(() => {})
  }

  const handleActionLogChange = actionLog => setData(current => ({ ...current, actionLog }))

  return data.preloader
    ? <Preloader/>
    : (
      <div className="epicforms-kit admin-page ef-entry response">
        {data.redirect ? <Navigate to={ from }/> : null}
        <Header response={ data } onSpamChange={ handleSpamChange }/>
        <Panel>
          <PanelHead title="Answers"/>
          <Body blurred={ data.blurred } fields={ data.fields } response={data}/>
        </Panel>
        <ActionLog uid={ uid } log={ data.actionLog } onChange={ handleActionLogChange }/>
      </div>
    )
}
