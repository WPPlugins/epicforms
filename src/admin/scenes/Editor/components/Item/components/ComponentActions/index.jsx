import React from 'react'

import Toolbar from '../../../Toolbar'
import ContextMenu from '../../../FieldMenu/ContextMenu'
import { AddonFieldActions } from '../../../../../../components/AddonSlots'
import useFieldActions from './useFieldActions'

/* The selected field's toolbar: Duplicate, Delete, and add-on entries (e.g. Move to step) under More. */
const ComponentActions = ({ id, component }) => {
  const { canDuplicate, onDuplicate, onDelete, addonProps } = useFieldActions( id, component )

  return (
    <Toolbar
      draggable
      onDuplicate={ onDuplicate }
      canDuplicate={ canDuplicate }
      onDelete={ onDelete }
      more={ <AddonFieldActions { ...addonProps } /> }
    />
  )
}

/* The same actions in a menu at the pointer, after a right-click on the field */
export const FieldContextMenu = ( { id, component, x, y, onClose } ) => {
  const { canDuplicate, onDuplicate, onDelete, addonProps } = useFieldActions( id, component )

  return (
    <ContextMenu x={ x } y={ y } canDuplicate={ canDuplicate } onDuplicate={ onDuplicate } onDelete={ onDelete } onClose={ onClose }>
      <AddonFieldActions { ...addonProps } />
    </ContextMenu>
  )
}

export default ComponentActions
