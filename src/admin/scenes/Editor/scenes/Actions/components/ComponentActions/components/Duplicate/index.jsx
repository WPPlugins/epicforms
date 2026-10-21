import React from 'react'
import usePackageWatch from '../../../../../../../../hooks/PackageWatch'
import { maxPerForm } from '../../../../../../data/limits'

export default function Duplicate ({ id, component, onDuplicate }) {

  const { actions } = usePackageWatch()

  const amount = maxPerForm( component )

  const exceeded = (actions[component] && actions[component] >= amount) || false

  return (
    <a
      href="#"
      className={ `constructor__dots-link constructor__dots-link_duplicate` + (exceeded ? ' disabled' : '') }
      onClick={
        e => {
          e.preventDefault()
          ! exceeded && onDuplicate.call(this, id)
        }
      }
    >
      Duplicate
    </a>
  )
}