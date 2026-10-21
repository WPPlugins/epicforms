import React, { useEffect, useState } from 'react'
import { Navigate, useParams } from 'react-router'

import { fetchSubmission } from '../../../../services/api'
import Header from './components/Header'
import Body from './components/Body'
import Breadcrumbs from './components/Breadcrumbs'
import Preloader from '../../../../components/preloaders/Pulse2'
import useBackLocation from '@epicformbuilder/admin/hooks/BackLocation'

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
          createdUTC: response.createdUTC
        })
      )
  }, [uid])

  return data.preloader
    ? <Preloader/>
    : (
      <>
        {data.redirect ? <Navigate to={ from }/> : null}
        <Breadcrumbs
          uid={ uid }
          name={ data.form.title }
        />
        <div className="wrapper-content">
          <section className="response">
            <Header response={ data }/>
            <Body blurred={ data.blurred } fields={ data.fields } response={data}/>
          </section>
        </div>
      </>
    )
}
