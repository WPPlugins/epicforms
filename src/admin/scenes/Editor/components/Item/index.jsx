import React, { useEffect } from 'react'
import { useDispatch, useSelector } from 'react-redux'
import { useMeasure } from '@uidotdev/usehooks'

import MoreSVG from '@epicformbuilder/admin/images/more.svg?react'
import ComponentActions from './components/ComponentActions'
import { updateLayoutHeight } from '@epicformbuilder/admin/data';
import useStep from '@epicformbuilder/admin/hooks/Step'
import { getFormSelector } from '@epicformbuilder/admin/data';
import { AddonFieldBadges } from '../../../../components/AddonSlots'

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

  function handleComponentHeightChange ( id, height ) {
    const layout = layoutMap[ id ]
    /* 4 is for margin values on an Item for react-grid-layout */
    const points = Math.ceil( height / 5 ) + 4
    if ( layout.minH !== points ) {
      dispatch( updateLayoutHeight( id, points ) )
    }
  }

  useEffect(() => {
    handleComponentHeightChange( id, height - 18 )
  }, [height]);

  return (
    <div
        className={ className }
        ref={ ref }
    >
      <div className="constructor__dots">
        <div className="btn btn__more">
          <MoreSVG/>
        </div>
        <ComponentActions id={ id } component={ component } />
      </div>
      <AddonFieldBadges id={ id } form={ form } />
      { children }
    </div>
  )
}
