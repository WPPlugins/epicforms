import React from 'react'

import Toolbar from '../../../../components/Toolbar'
import usePackageWatch from '@epicformbuilder/admin/hooks/PackageWatch'
import { maxPerForm } from '../../../../data/limits'

/* The selected action's toolbar: Duplicate (while the form may have another) and Delete. */
export default function ComponentActions ({ id, component, onDuplicate, onRemove }) {
  const { actions } = usePackageWatch()
  const canDuplicate = ( actions[ component ] ?? 0 ) < maxPerForm( component )

  return (
    <Toolbar
      onDuplicate={ () => onDuplicate( id ) }
      canDuplicate={ canDuplicate }
      onDelete={ () => onRemove( id ) }
    />
  )
}
