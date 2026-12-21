import React, { useEffect } from 'react'
import { useDispatch, useSelector } from 'react-redux'
import { useMeasure } from '@uidotdev/usehooks'

import ComponentActions from './components/ComponentActions'
import { updateLayoutHeight } from '@epicformbuilder/admin/data';
import useStep from '@epicformbuilder/admin/hooks/Step'
import { getFormSelector } from '@epicformbuilder/admin/data';
import { AddonFieldBadges } from '../../../../components/AddonSlots'
import { rowsFor } from './rows'

export default function Item( { id, component, children, className } ) {

  const [ ref, { height } ] = useMeasure()

  const form = useSelector( getFormSelector )
  const dispatch = useDispatch()
  const { step } = useStep()

  const layoutMap = form.steps[ step ].layout.reduce(
      ( acc, l ) => {
        acc[ l.i ] = l
        return acc
      },
      {}
  )

  /* The field's content, in grid rows, is its minimum height (the store keeps a
     field at its minimum hugging its content: data/form/reducer.js). */
  useEffect( () => {
    const rows = rowsFor( height )
    const layout = layoutMap[ id ]

    if ( null !== rows && layout && layout.minH !== rows ) {
      dispatch( updateLayoutHeight( id, rows ) )
    }
  }, [ height ] )

  return (
    <div
        className={ className }
        ref={ ref }
    >
      <ComponentActions id={ id } component={ component } />
      <AddonFieldBadges id={ id } form={ form } />
      { children }
    </div>
  )
}
