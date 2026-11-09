import React from 'react'
import { HashRouter, Routes, Route } from 'react-router'

import './admin.scss'

import Popup             from './components/Popup/Popup'
import Editor            from './scenes/Editor'
import General           from './scenes/Editor/scenes/General'
import Fields            from './scenes/Editor/scenes/Fields'
import Actions           from './scenes/Editor/scenes/Actions'
import Dashboard         from './scenes/Dashboard'
import Form              from './scenes/Dashboard/scenes/Form'
import Responses         from './scenes/Dashboard/scenes/Form/scenes/Responses'
import Statistics        from './scenes/Dashboard/scenes/Form/scenes/Statistics'
import Export            from './scenes/Dashboard/scenes/Form/scenes/Export'
import Templates         from './scenes/Dashboard/scenes/Templates'
import FormsAndResponses from './scenes/Dashboard/scenes/FormsAndResponses'
import Response          from './scenes/Dashboard/scenes/Response'
import Logs              from './scenes/Dashboard/scenes/Logs'
import Settings          from './scenes/Dashboard/scenes/Settings'
import Index             from './scenes/Dashboard/scenes/Index'
import { AddonPage }     from './components/AddonSlots'

import { PopupContextProvider } from './contexts/Popup'
import { BackLocationContextProvider } from './contexts/BackLocation'
import { PluginsContextProvider } from '@epicformbuilder/common/contexts/Plugins'
import ConfigurationLoader from '@epicformbuilder/common/services/ConfigurationLoader'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { exposeEditorApi } from './editorApi'
import { useBoot } from './useBoot'

// Load the configuration, then the add-ons, which need it.
async function boot () {
  await ConfigurationLoader.load( "admin" )
  // Add-on editor code imports its building blocks from this global.
  exposeEditorApi()
  await PluginsLoader.load()
}

export default function App () {
  const state = useBoot( boot )

  if ( 'loading' === state.status ) {
    return (
      <div className="app-boot" role="status">
        <span className="app-boot__spinner" aria-hidden="true" />
        <p className="app-boot__text">Loading Epic Forms…</p>
      </div>
    )
  }

  if ( 'failed' === state.status ) {
    return (
      <div className="app-boot" role="alert">
        <p className="app-boot__title">Epic Forms couldn’t load</p>
        <p className="app-boot__text">
          Reload the page to try again. If this keeps happening, the browser console has the details.
        </p>
        <p className="app-boot__error">{ state.error.message }</p>
        <button type="button" className="button button-primary" onClick={ () => window.location.reload() }>
          Reload
        </button>
      </div>
    )
  }

  return (
      <HashRouter>
        <PluginsContextProvider>
          <BackLocationContextProvider>
            <PopupContextProvider>
              <Routes path="/">
                <Route path="editor/:uid" element={ <Editor /> }>
                  <Route path={ `general` } element={ <General /> } />
                  <Route path={ `fields` } element={ <Fields /> } />
                  <Route path={ `actions` } element={ <Actions /> } />
                  <Route path={ `logic` } element={ <div>Logic</div> } />
                </Route>
                <Route element={ <Dashboard /> }>
                  <Route path={ `form/:uid` } element={ <Form/> }>
                    <Route path={ `responses` } element={ <Responses/> } />
                    <Route path={ `statistics` } element={ <Statistics/> } />
                    <Route path={ `export` } element={ <Export/> } />
                  </Route>
                  <Route path={ `templates` } element={ <Templates/> } />
                  <Route path={ `forms-and-responses` } element={ <FormsAndResponses/> } />
                  <Route path={ `response/:uid` } element={ <Response/> } />
                  <Route path={ `settings` } element={ <Settings/> } />
                  <Route path={ `logs` } element={ <Logs/> } />
                  <Route path={ `addon/:path` } element={ <AddonPage/> } />
                  <Route index element={ <Index/> } />
                </Route>
              </Routes>
              <Popup />
            </PopupContextProvider>
          </BackLocationContextProvider>
        </PluginsContextProvider>
      </HashRouter>
  )
}
