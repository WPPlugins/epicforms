import React, { useEffect, useState } from 'react'

import Grid from './components/Grid'
import List from './components/List'
import { FormsListContextProvider } from '../../../../contexts/FormsList'
import LoadMore from './components/LoadMore'
import {
  fetchSettings,
  updateSettings,
} from '../../../../services/api'

export default function FormsAndResponses () {
  const VIEW_GRID = 'grid'
  const VIEW_LIST = 'list'

  const [ settings, setSettings ] = useState( {} )
  const view = settings.forms_and_responses_view || VIEW_GRID

  const handleViewChange = view => async e => {
    e.preventDefault()
    const response = await updateSettings( { "forms_and_responses_view": view } )
    if ( response && response.result ) {
      setSettings( { ...settings, forms_and_responses_view: view } )
    }
  }

  useEffect(() => {
    fetchSettings().then( data => setSettings( data ) )
  }, []);

  return (
    <div className="wrapper-content">
      <section className="title-page__section">
        <div className="title-page__item">
          <div className="top-title">
            Forms
          </div>
          <div className="top-title__subtitle">
            All your forms are listed here
          </div>
        </div>
        <div className="title-page__item">
          <div className="block-view__container">
            <div className={`block-view__item` + ( VIEW_GRID === view ? ` active` : '' ) }
                 onClick={ handleViewChange( VIEW_GRID ) }>
              <div className="block-view__grid"/>
            </div>
            <div className={`block-view__item` + ( VIEW_LIST === view ? ` active` : '') }
                 onClick={ handleViewChange( VIEW_LIST ) }>
              <div className="block-view__list"/>
            </div>
          </div>
        </div>
      </section>
      <section className="forms-page">
        <FormsListContextProvider>
          {
            VIEW_GRID === view
              ? <Grid />
              : <List
                  handleDuplicate={ () => {} }
                  handleEdit={ () => {} }
                  handleRedirect={ () => {} }
                  handleDelete={ () => {} }
                  handleQr={ () => {} }
                />
          }
          <LoadMore />
        </FormsListContextProvider>
      </section>
    </div>
  )
}
