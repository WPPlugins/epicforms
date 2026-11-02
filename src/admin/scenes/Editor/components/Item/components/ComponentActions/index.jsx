import React, {useCallback} from 'react'
import {useDispatch, useSelector} from 'react-redux'
import uuid4 from 'uuid4'
import PropTypes from 'prop-types'

import './index.css'
import Delete from './components/Delete'
import Duplicate from './components/Duplicate'
import { duplicateComponent, removeComponent, getFormSelector, replaceForm } from '@epicformbuilder/admin/data'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import useStep from '@epicformbuilder/admin/hooks/Step'
import { AddonFieldActions } from '../../../../../../components/AddonSlots'

const ComponentActions = ({ id, component }) => {

    const dispatch = useDispatch()
    const form = useSelector( getFormSelector )
    const { step, setStep } = useStep()
    const { close: closeSidebar, editField } = useSidebar()

    const onRemove = useCallback(
        id => {
            closeSidebar()
            dispatch( removeComponent( id ) )
        },
        [dispatch, closeSidebar]
    )

    const onDuplicate = useCallback(
        id => {
            closeSidebar()
            dispatch( duplicateComponent( id, uuid4() ) )
        },
        [dispatch, closeSidebar]
    )

    return (
      <div className="constructor__dots-content">
        <Delete id={ id } onRemove={ onRemove } />
        <Duplicate id={ id } component={ component } onDuplicate={ onDuplicate } />
        <AddonFieldActions
          id={ id }
          component={ component }
          form={ form }
          step={ step }
          replaceForm={ next => dispatch( replaceForm( next ) ) }
          selectField={ ( fieldId, to ) => { setStep( to ); editField( fieldId ) } }
        />
      </div>
    )
}

ComponentActions.propType = {
  id: PropTypes.number.isRequired,
  onDuplicate: PropTypes.func.isRequired,
  onRemove: PropTypes.func.isRequired,
}

export default ComponentActions