import React from 'react'
import MoreSVG from '../../../../../../images/more.svg?react'
import Delete from './components/Delete'
import Duplicate from './components/Duplicate'

export default function ComponentActions ({ id, component, onDuplicate, onRemove }) {
  return (
    <div className="constructor__dots">
      <div className="btn btn__more">
        <MoreSVG/>
      </div>
      <div className="constructor__dots-content">
        <Delete id={ id } onRemove={ onRemove } />
        <Duplicate id={ id } component={ component } onDuplicate={ onDuplicate } />
      </div>
    </div>
  )
}