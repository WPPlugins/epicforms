import React, { useEffect, useState } from 'react'
import { Outlet, useParams } from 'react-router'

import { fetchForm } from '../../../../services/api'
import Header from './components/Header'
import Breadcrumbs from './components/Breadcrumbs'
import Preloader from '../../../../components/preloaders/Pulse2'

export default function Form () {

  const { uid } = useParams()

  const [state, setState] = useState({
    preloader: true,
    form: {}
  })

  useEffect(() => {
    fetchForm(uid)
      .then(form => setState({
        preloader: false,
        form: form
      }))
  }, [uid])

  /* EVENT HANDLERS */
  function handleEdit(uid, data) {
    setState({
      ...state,
      form: Object.assign(
        {},
        state.form,
        {
          title: data.title,
          description: data.description
        }
      )
    })
  }
  /* END EVENT HANDLERS */

  return state.preloader
    ? <Preloader/>
    : (
      <>
        <Breadcrumbs
          uid={ uid }
          form={ state.form }
          handleEdit={ handleEdit }
        />
        <div className="wrapper-content">
          <Header
            uid={ state.form.uid }
            title={ state.form.title }
            description={ state.form.description }
          />

          <Outlet context={ { form: state.form } } />

        </div>
      </>
    )
}