import React from 'react'
import { useDispatch, useSelector } from 'react-redux'

import { updateAllActionsProperty } from '@epicformbuilder/admin/data'

import Switch from '../PanelSwitch'

const MESSAGES = [ 'SuccessMessage', 'FailureMessage', 'ProcessingMessage' ]

function haveAnyActiveOn( store ) {
  return Boolean( store.Editor.data.form.actions
    .filter( action => ! MESSAGES.includes( action.component ) )
    .find( action => action.active ) )
}

/* The right-hand panel on the Actions tab while no action is selected. */
export default function ActionsPanel() {
  const dispatch = useDispatch()
  const activeOn = useSelector( haveAnyActiveOn )

  return (
    <div className="components-panel-content">
      <div className="components-panel__section">
        <div className="components-panel__title">Actions</div>
        <div className="components-panel__subtitle">What happens when someone submits the form</div>
      </div>
      <div className="components-panel__section">
        <Switch id="actions-all-active" checked={ activeOn } onChange={ on => dispatch( updateAllActionsProperty( 'active', on ) ) }>All actions active</Switch>
      </div>
      <div className="components-panel__tip">Click an action to edit it.</div>
    </div>
  )
}
