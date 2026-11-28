import React from 'react'
import { batch, useDispatch, useSelector } from 'react-redux'
import uuid4 from 'uuid4'

import { getComponent } from '@epicformbuilder/admin/editor/components'

import './index.css'
import {
  addAction,
  duplicateAction,
  removeAction,
  updateActionProperty,
  getFormSelector,
} from '@epicformbuilder/admin/data';

import ComponentActions from './components/ComponentActions'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { groupActions } from '../../data/actionGroups'
import { addonCatalog } from '../../data/addonCatalog'
import { buildPaletteSections } from '../../data/addonPalette'

import defaults from '@epicformbuilder/admin/editor/components/defaults'

export default function Actions() {
  const form = useSelector( getFormSelector )
  const dispatch = useDispatch()
  const { sidebar: { settings: { id: selectedElement } }, close: closeSidebar, editAction } = useSidebar()

  const actions = form.actions.map( a => a.component, [] )
  /* Adding default action components */
  batch(() => {
    ! actions.includes( 'SuccessMessage' )    && dispatch( addAction( uuid4(), 'SuccessMessage', defaults['SuccessMessage']?.properties ) )
    ! actions.includes( 'FailureMessage' )    && dispatch( addAction( uuid4(), 'FailureMessage', defaults['FailureMessage']?.properties ) )
    ! actions.includes( 'ProcessingMessage' ) && dispatch( addAction( uuid4(), 'ProcessingMessage', defaults['ProcessingMessage']?.properties ) )
  })

  const handleRemove = id => {
    closeSidebar()
    dispatch( removeAction( id ) )
  }

  const handleDuplicate = id => {
    const copy = uuid4()
    dispatch( duplicateAction( id, copy ) )
    editAction( copy )
  }

  function handleClick(id, active) {
    return e => {
      e.preventDefault()
      e.stopPropagation()
      if ( 'slider round' === e.target.className ) {
        dispatch( updateActionProperty( id, 'active', !active ) )
      } else {
        editAction( id )
      }
    }
  }

  /* Add-on actions sit under the heading of their list section */
  const activePluginSlugs = Object.keys( window.__EPICFORMBUILDER__?.__PLUGINS__ ?? {} )
  const sectionOf = Object.fromEntries(
    buildPaletteSections( 'actions', PluginsLoader.editorParts(), addonCatalog, activePluginSlugs )
      .flatMap( section => section.tiles.map( tile => [ tile.name, section.title ] ) )
  )

  function getActionItems( actions ) {
    return actions.map(action => {
      const Component = getComponent( action.component )
      const permanent = ['SuccessMessage', 'FailureMessage', 'ProcessingMessage'].includes(action.component)
      return (
        <div
          key={ action.id }
          onClick={ handleClick(action.id, action.active) }
          className={ `constructor__component constructor__component_actions` + (action.id === selectedElement ? ` active` : '') + ` ${ action.component }` }
        >
          {
            ! permanent &&
            <ComponentActions
              id={ action.id }
              component={ action.component }
              onDuplicate={ handleDuplicate }
              onRemove={ handleRemove }
            />
          }
          <div className="switch__container switch__container_action">
            <label className="switch" htmlFor={ `${ action.id }-set-active` }>
              <input
                id={ `${ action.id }-set-active` }
                type="checkbox"
                checked={ action.active }
                onChange={ () => {} }
              />
              <div className={ `slider round` + (permanent ? ` disabled` : ``) }/>
            </label>
            <Component {...action} />
          </div>
        </div>
      )
    })
  }

  return (
    <div className="editor-wrapper">
      <section className="constructor">
        { groupActions( form.actions, component => sectionOf[ component ] ?? null ).map( group => (
          <div key={ group.title } className="constructor__action-group">
            <div className="constructor__action-group-title">{ group.title }</div>
            { getActionItems( group.actions ) }
          </div>
        ) ) }
      </section>
    </div>
  )
}
