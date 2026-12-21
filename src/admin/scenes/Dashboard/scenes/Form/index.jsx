import React, { useEffect, useState } from 'react'
import { NavLink, Outlet, useParams, useSearchParams } from 'react-router'
import { __ } from '@wordpress/i18n'

import { fetchForm } from '../../../../services/api'
import Header from './components/Header'
import Preloader from '../../../../components/preloaders/Pulse2'
import './form.scss'

/* Where the way back goes: the `from` the page was opened with, else the Forms list. */
const backTo = from => ( from && from.startsWith( '/' ) ? from : '/forms-and-responses' )

export default function Form () {

  const { uid } = useParams()
  const [ params ] = useSearchParams()
  const from = backTo( params.get( 'from' ) )

  const [ state, setState ] = useState( { preloader: true, form: {} } )

  useEffect( () => {
    setState( { preloader: true, form: {} } )
    fetchForm( uid )
      .then( form => setState( { preloader: false, form: form || {} } ) )
      .catch( () => setState( { preloader: false, form: {} } ) )
  }, [ uid ] )

  if ( state.preloader ) {
    return <Preloader/>
  }

  const tabs = [
    [ 'responses', __( 'Submissions', 'epicforms' ) ],
    [ 'statistics', __( 'Statistics', 'epicforms' ) ],
    [ 'export', __( 'Export', 'epicforms' ) ],
  ]

  return (
    <div className="epicforms-kit admin-page ef-form-page">
      <Header form={ { uid, ...state.form } } from={ from } />
      <nav className="ef-form-tabs" aria-label={ __( 'Form sections', 'epicforms' ) }>
        { tabs.map( ( [ path, label ] ) => (
          <NavLink
            key={ path }
            to={ `/form/${ uid }/${ path }?from=${ encodeURIComponent( from ) }` }
            className={ ( { isActive } ) => 'ef-tab' + ( isActive ? ' ef-tab--on' : '' ) }
          >
            { label }
          </NavLink>
        ) ) }
      </nav>
      <Outlet context={ { form: state.form } } />
    </div>
  )
}
