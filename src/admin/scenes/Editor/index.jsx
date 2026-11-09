import React, { useCallback, useEffect, useState } from 'react'
import { Outlet, useParams } from 'react-router'
import { Provider, useDispatch, useSelector } from 'react-redux'

import { store, load, replaceForm, FAILED, IN_PROGRESS, SUCCEEDED } from '@epicformbuilder/admin/data'

import Error from './components/Error'
import Loader from './components/Loader'
import Header from './components/Header'
import Sidebar from './components/Sidebar'
import AvailableFieldsList from './scenes/Fields/components/AvailableFieldsList'
import Settings from '@epicformbuilder/admin/editor/components/Settings'
import AvailableActionsList from './scenes/Actions/components/AvailableActionsList'
import { AddonEditorPanels } from '../../components/AddonSlots'
import ErrorBoundary from '../../components/AddonSlots/ErrorBoundary'
import AIPanel from './ai/Panel'
import SettingsWindow from '../../components/SettingsWindow'
import { PackageWatchContextProvider } from '../../contexts/PackageWatch'
import { SidebarContextProvider } from '../../contexts/Sidebar'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import useStep from '@epicformbuilder/admin/hooks/Step'
import { StepContextProvider } from '../../contexts/Step'
import {
  ConfigurationWatchContextProvider
} from '../../contexts/ConfigurationWatch/index.js';

/* The AI Assistant shares the editor-panel slot with add-on panels (their keys are `<part>-<id>`) */
const AI_PANEL = 'core-ai'

function Editor () {

  const { uid } = useParams()
  const { sidebar, close: closeSidebar } = useSidebar()
  const { setStep } = useStep()
  const loadStatus = useSelector(store => store.Editor.progress.loading)
  const form = useSelector(store => store.Editor.data.form)
  const dispatch = useDispatch()
  const sidebarOpen = (({ fields, actions, settings }) => fields || actions || settings )(sidebar.show)
  const sidebarClassName = sidebarOpen ? 'components-panel-open' : ''

  /* An add-on editor panel shares the right-hand side with the sidebar: only one shows at a time */
  const [ openPanel, setOpenPanel ] = useState( null )
  const panelClassName = openPanel ? 'editor-panel-open' : ''

  useEffect( () => {
    sidebarOpen && setOpenPanel( null )
  }, [ sidebarOpen ] )

  const openOrClosePanel = useCallback( key => {
    key && closeSidebar()
    setOpenPanel( key )
  }, [ closeSidebar ] )

  const replace = useCallback( next => {
    dispatch( replaceForm( next ) )
    /* the replacement may have fewer steps than the one being shown */
    setStep( step => Math.max( 0, Math.min( step, ( next.steps?.length ?? 1 ) - 1 ) ) )
  }, [] )

  useEffect( () => {
    dispatch( load( uid ) )
  }, [uid])

  switch ( loadStatus ) {
    case SUCCEEDED:
      return (
        <div className={`wrapper wrapper_white wrapper_editor ${sidebarClassName} ${panelClassName}`}>
          <ConfigurationWatchContextProvider>
            <Header uid={ uid } />
          </ConfigurationWatchContextProvider>

          <div className="slide-part">
            <Outlet/>
            <footer className="footer">
              <div className="footer__item">
                <div className="footer__text">
                  Proudly delivered to you by Epic Solutions Limited
                </div>
              </div>
            </footer>
          </div>

          <Sidebar>
            { sidebar.show.fields && <AvailableFieldsList/> }

            { sidebar.show.actions && <AvailableActionsList/> }

            { sidebar.show.settings && <Settings/> }
          </Sidebar>

          <ErrorBoundary fallback={ <></> }>
            <AIPanel
              isOpen={ AI_PANEL === openPanel }
              open={ () => openOrClosePanel( AI_PANEL ) }
              close={ () => openOrClosePanel( null ) }
              form={ form }
              replaceForm={ replace }
            />
          </ErrorBoundary>

          <AddonEditorPanels openPanel={ openPanel } setOpenPanel={ openOrClosePanel } form={ form } replaceForm={ replace } />

          <SettingsWindow />
        </div>
      )
    case FAILED:
      return <Error/>
    case IN_PROGRESS:
    default:
      return <Loader/>
  }
}

/* @TODO: try to createStore inside useEffect inside the component instead of global scope */
export default function Index () {
  return (
    <Provider store={ store }>
      <PackageWatchContextProvider>
        <SidebarContextProvider>
          <StepContextProvider>
            <Editor />
          </StepContextProvider>
        </SidebarContextProvider>
      </PackageWatchContextProvider>
    </Provider>
  )
}
