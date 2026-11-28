import { useCallback } from 'react'
import { useDispatch, useSelector } from 'react-redux'
import uuid4 from 'uuid4'

import { duplicateComponent, removeComponent, getFormSelector, replaceForm } from '@epicformbuilder/admin/data'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import useStep from '@epicformbuilder/admin/hooks/Step'
import usePackageWatch from '@epicformbuilder/admin/hooks/PackageWatch'
import { maxPerForm } from '../../../../data/limits'

/**
 * What a canvas field's toolbar and right-click menu can do to it:
 * duplicate it (the copy gets selected), delete it, and the props core
 * hands add-on entries (`fieldActions`).
 */
export default function useFieldActions( id, component ) {
  const dispatch = useDispatch()
  const form = useSelector( getFormSelector )
  const { step, setStep } = useStep()
  const { close: closeSidebar, editField } = useSidebar()
  const { fields } = usePackageWatch()

  const onDelete = useCallback( () => {
    closeSidebar()
    dispatch( removeComponent( id ) )
  }, [ dispatch, closeSidebar, id ] )

  const onDuplicate = useCallback( () => {
    const copy = uuid4()
    dispatch( duplicateComponent( id, copy ) )
    editField( copy )
  }, [ dispatch, editField, id ] )

  return {
    canDuplicate: ( fields[ component ] ?? 0 ) < maxPerForm( component ),
    onDuplicate,
    onDelete,
    addonProps: {
      id,
      component,
      form,
      step,
      replaceForm: next => dispatch( replaceForm( next ) ),
      selectField: ( fieldId, to ) => { setStep( to ); editField( fieldId ) },
    },
  }
}
