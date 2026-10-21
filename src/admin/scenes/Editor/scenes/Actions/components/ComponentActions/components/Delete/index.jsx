import React from 'react'

export default function Delete ({ id, onRemove }) {
  return (
    <a
      href="#"
      className="constructor__dots-link constructor__dots-link_del"
      onClick={
        e => {
          e.preventDefault()
          e.stopPropagation()
          onRemove.call(this, id)
        }
      }
    >
      Delete
    </a>
  )
}