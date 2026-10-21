import React from 'react'
import PropTypes from 'prop-types'

import './index.css'

const ComponentOverlay = ({ id, selectedId, getDragState, onSelect }) => {

  const handleClick = e => {
    e.preventDefault()
    if (!getDragState()) {
      onSelect.call(this, id)
    }
  }

  const className = () =>
    id === selectedId
      ? 'form-group-overlay selected'
      : 'form-group-overlay'

  return (
    <div className={className()} onClick={handleClick}></div>
  )
}

ComponentOverlay.propType = {
  id: PropTypes.string.isRequired,
  selectedId: PropTypes.string.isRequired,
  getDragState: PropTypes.func.isRequired,
  onSelect: PropTypes.func.isRequired,
}

export default ComponentOverlay