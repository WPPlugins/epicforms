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
  updateAllActionsProperty,
  getFormSelector,
} from '@epicformbuilder/admin/data';

import ComponentActions from './components/ComponentActions'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'

import defaults from '@epicformbuilder/admin/editor/components/defaults'

function haveAnyActiveOn(store) {
  return Boolean(store.Editor.data.form.actions
    .filter(action => !['SuccessMessage', 'FailureMessage', 'ProcessingMessage'].includes(action.component))
    .find(action => action.active)
  )
}

export default function Actions() {
  const form = useSelector( getFormSelector )
  const dispatch = useDispatch()
  const showActiveOn = useSelector( haveAnyActiveOn )
  const { sidebar: { settings: { id: selectedElement } }, close: closeSidebar, addAction: addActionSidebar, editAction } = useSidebar()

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
    closeSidebar()
    dispatch( duplicateAction( id, uuid4() ) )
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

  function getActionItems() {
    return form.actions.map(action => {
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

  function handleActive(e) {
    dispatch( updateAllActionsProperty( 'active', e.target.checked ) )
  }

  return (
    <>
      <div className="top-panel-editor">
        <div className="top-panel-editor__item top-panel-editor__item_flex">
          <div className="switch__container">
            <label className="switch" htmlFor="checkbox-active">
              <input
                id="checkbox-active"
                type="checkbox"
                checked={ showActiveOn }
                onChange={ handleActive }
              />
              <div className="slider round"/>
            </label>
            <span className="switch__text">Active</span>
          </div>
        </div>
      </div>
      <div className="editor-wrapper">
        <section className="constructor">
          { getActionItems() }
          <div className="constructor__add-component" onClick={ e => addActionSidebar() }>
            <span>Add Action</span>
          </div>
        </section>
      </div>
    </>
  )
}
