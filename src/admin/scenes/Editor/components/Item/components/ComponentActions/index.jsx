import React, {useCallback} from 'react'
import {useDispatch} from 'react-redux'
import uuid4 from 'uuid4'
import PropTypes from 'prop-types'

import './index.css'
import Delete from './components/Delete'
import Duplicate from './components/Duplicate'
import { duplicateComponent, removeComponent } from '@epicformbuilder/admin/data'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'

const ComponentActions = ({ id, component }) => {

    const dispatch = useDispatch()
    const { close: closeSidebar } = useSidebar()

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
      </div>
    )
}

ComponentActions.propType = {
  id: PropTypes.number.isRequired,
  onDuplicate: PropTypes.func.isRequired,
  onRemove: PropTypes.func.isRequired,
}

export default ComponentActions