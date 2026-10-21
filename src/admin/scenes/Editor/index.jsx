import React, { useEffect } from 'react'
import { Outlet, useParams } from 'react-router'
import { Provider, useDispatch, useSelector } from 'react-redux'

import { store, load, FAILED, IN_PROGRESS, SUCCEEDED } from '@epicformbuilder/admin/data'

import Error from './components/Error'
import Loader from './components/Loader'
import Header from './components/Header'
import Sidebar from './components/Sidebar'
import AvailableFieldsList from './scenes/Fields/components/AvailableFieldsList'
import Settings from '@epicformbuilder/admin/editor/components/Settings'
import AvailableActionsList from './scenes/Actions/components/AvailableActionsList'
import { PackageWatchContextProvider } from '../../contexts/PackageWatch'
import { SidebarContextProvider } from '../../contexts/Sidebar'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import { StepContextProvider } from '../../contexts/Step'
import {
  ConfigurationWatchContextProvider
} from '../../contexts/ConfigurationWatch/index.js';

function Editor () {

  const { uid } = useParams()
  const { sidebar } = useSidebar()
  const loadStatus = useSelector(store => store.Editor.progress.loading)
  const dispatch = useDispatch()
  const sidebarClassName = (({ fields, actions, settings }) => fields || actions || settings )(sidebar.show)  ? 'components-panel-open' : ''

  useEffect( () => {
    dispatch( load( uid ) )
  }, [uid])

  switch ( loadStatus ) {
    case SUCCEEDED:
      return (
        <div className={`wrapper wrapper_white wrapper_editor ${sidebarClassName}`}>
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
