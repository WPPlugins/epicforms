import React, { useCallback, useEffect, useState } from 'react'
import { Outlet, useLocation, useParams } from 'react-router'
import { Provider, useDispatch, useSelector } from 'react-redux'

import { store, load, replaceForm, getFieldSettingsSelector, getActionSettingsSelector, FAILED, IN_PROGRESS, SUCCEEDED } from '@epicformbuilder/admin/data'

import Error from './components/Error'
import Loader from './components/Loader'
import Header from './components/Header'
import Sidebar from './components/Sidebar'
import AvailableFieldsList from './scenes/Fields/components/AvailableFieldsList'
import Settings from '@epicformbuilder/admin/editor/components/Settings'
import AvailableActionsList from './scenes/Actions/components/AvailableActionsList'
import FormOutline from './components/FormOutline'
import ActionsPanel from './components/ActionsPanel'
import { editorTab, rightPanel, rails } from './data/panels'
import Rail from './components/Rail'
import { useFoldedAdminMenu } from './hooks/useFoldedAdminMenu'
import { useMediaQuery } from './hooks/useMediaQuery'
import CloseSVG from '@epicformbuilder/admin/images/close.svg?react'
import './layout.css'

/* Mirrors the breakpoints in layout.css */
const WIDE_QUERY = '(min-width: 1620px)'
const ROOMY_QUERY = '(min-width: 1040px)'
import { AddonEditorPanels } from '../../components/AddonSlots'
import ErrorBoundary from '../../components/AddonSlots/ErrorBoundary'
import AIPanel from './ai/Panel'
import { featureEnabled } from '../../services/features'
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
  const { pathname } = useLocation()
  const { sidebar, close: closeSidebar } = useSidebar()
  const { step, setStep } = useStep()
  const loadStatus = useSelector(store => store.Editor.progress.loading)
  const form = useSelector(store => store.Editor.data.form)
  const dispatch = useDispatch()

  useFoldedAdminMenu()

  /* Left: what can be added on this tab. Right: the selection's settings, else the tab's own panel */
  const tab = editorTab( pathname )
  const selectedField = useSelector( getFieldSettingsSelector( step, sidebar.settings.id ) )
  const selectedAction = useSelector( getActionSettingsSelector( sidebar.settings.id ) )
  const selectionExists = Boolean( sidebar.settings.fields ? selectedField : sidebar.settings.actions && selectedAction )
  const panel = rightPanel( tab, sidebar, selectionExists )

  /* The AI Assistant or an add-on panel takes the right-hand side while open; their launchers sit in the top bar */
  const [ openPanel, setOpenPanel ] = useState( null )
  const [ launcherTarget, setLauncherTarget ] = useState( null )

  /* When the columns don't fit, the Form / Actions panel and the list open on demand, over the form */
  const wide = useMediaQuery( WIDE_QUERY )
  const roomy = useMediaQuery( ROOMY_QUERY )
  const [ optionsOpen, setOptionsOpen ] = useState( false )
  const [ listOpen, setListOpen ] = useState( false )
  const ownPanel = 'form' === panel || 'actions' === panel
  const showPanel = Boolean( panel ) && ! openPanel && ( wide || 'settings' === panel || optionsOpen )

  /* Selecting something brings its settings back and folds the options away */
  useEffect( () => {
    '' !== sidebar.settings.id && setOpenPanel( null )
    setOptionsOpen( false )
  }, [ sidebar.settings.id ] )

  const openOrClosePanel = useCallback( key => {
    setOpenPanel( key )
  }, [] )

  /* Escape deselects, unless the visitor is typing */
  useEffect( () => {
    const onKeyDown = e => {
      if ( 'Escape' !== e.key || e.target?.closest?.( 'input, textarea, select, [contenteditable="true"]' ) ) {
        return
      }
      closeSidebar()
      setOptionsOpen( false )
      setListOpen( false )
    }
    document.addEventListener( 'keydown', onKeyDown )
    return () => document.removeEventListener( 'keydown', onKeyDown )
  }, [ closeSidebar ] )

  /* A click on an empty spot of the form deselects */
  const deselectOnEmptyClick = e => {
    if ( ! e.target.closest( '.react-grid-item, .constructor__pinned, .constructor__component, button, a, input, select, textarea, label' ) ) {
      closeSidebar()
      setOptionsOpen( false )
      setListOpen( false )
    }
  }

  /* The folded columns leave a rail on their edge; opening one folds the other */
  const folded = rails( tab, wide, roomy )
  const toggleList = () => {
    setListOpen( open => ! open )
    setOptionsOpen( false )
  }
  const toggleOptions = () => {
    setOpenPanel( null )
    setOptionsOpen( open => ! open )
    setListOpen( false )
  }

  const sidebarClassName = ( showPanel ? 'components-panel-open' : '' ) + ( folded.panel ? ' editor-panel-railed' : '' )
  const panelClassName = openPanel ? 'editor-panel-open' : ''
  const listClassName = 'general' !== tab ? 'editor-list-open' + ( listOpen ? ' editor-list-shown' : '' ) : ''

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
        <div className={`wrapper wrapper_white wrapper_editor ${listClassName} ${sidebarClassName} ${panelClassName}`}>
          <ConfigurationWatchContextProvider>
            <Header uid={ uid } onLaunchers={ setLauncherTarget } />
          </ConfigurationWatchContextProvider>

          { 'general' !== tab && (
            <aside className="editor-list">
              { 'fields' === tab ? <AvailableFieldsList/> : <AvailableActionsList/> }
            </aside>
          ) }

          <div className="slide-part" onClick={ deselectOnEmptyClick }>
            <Outlet/>
            <footer className="footer">
              <div className="footer__item">
                <div className="footer__text">
                  Proudly delivered to you by Epic Solutions Limited
                </div>
              </div>
            </footer>
          </div>

          { folded.list && <Rail side="list" label={ folded.list } expanded={ listOpen } onClick={ toggleList }/> }
          { folded.panel && <Rail side="panel" label={ folded.panel } expanded={ ownPanel && showPanel } onClick={ toggleOptions }/> }

          { showPanel && (
            <Sidebar>
              { ownPanel && ! wide && (
                <button type="button" className="btn btn__close-panel components-panel__overlay-close" onClick={ () => setOptionsOpen( false ) } aria-label="Close">
                  <CloseSVG/>
                </button>
              ) }
              { 'settings' === panel && <Settings/> }
              { 'form' === panel && <FormOutline/> }
              { 'actions' === panel && <ActionsPanel/> }
            </Sidebar>
          ) }

          { featureEnabled( 'aiAssistant' ) && (
            <ErrorBoundary fallback={ <></> }>
              <AIPanel
                isOpen={ AI_PANEL === openPanel }
                open={ () => openOrClosePanel( AI_PANEL ) }
                close={ () => openOrClosePanel( null ) }
                form={ form }
                replaceForm={ replace }
                launcherTarget={ launcherTarget }
              />
            </ErrorBoundary>
          ) }

          <AddonEditorPanels openPanel={ openPanel } setOpenPanel={ openOrClosePanel } form={ form } replaceForm={ replace } launcherTarget={ launcherTarget } />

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
