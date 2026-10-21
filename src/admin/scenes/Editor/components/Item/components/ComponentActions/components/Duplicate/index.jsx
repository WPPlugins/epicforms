import React from 'react'
import usePackageWatch from '@epicformbuilder/admin/hooks/PackageWatch'
import { maxPerForm } from '../../../../../../data/limits'

export default function Duplicate ({ id, component, onDuplicate }) {

  const { fields } = usePackageWatch()

  const amount = maxPerForm( component )

  const exceeded = (fields[component] && fields[component] >= amount) || false

  return (
    <a
      href="#"
      className={ `constructor__dots-link constructor__dots-link_duplicate` + (exceeded ? ' disabled' : '') }
      onClick={
        e => {
          e.preventDefault()
          e.stopPropagation()
          !exceeded && onDuplicate.call(this, id)
        }
      }
    >
      Duplicate
    </a>
  )
}