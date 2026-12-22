import React, { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react'
import { useDispatch, useSelector } from 'react-redux'

import ComponentActions from './components/ComponentActions'
import { updateLayoutHeight } from '@epicformbuilder/admin/data';
import useStep from '@epicformbuilder/admin/hooks/Step'
import { getFormSelector } from '@epicformbuilder/admin/data';
import { AddonFieldBadges } from '../../../../components/AddonSlots'
import { contentHeight, rowsFor } from './rows'

/**
 * The field box's content height (./rows contentHeight), kept current: on
 * every render (a setting changed what the field shows) and whenever the box
 * changes size on its own (an image or a card loaded).
 */
function useContentHeight() {
  const [ height, setHeight ] = useState( null )
  const box = useRef( null )
  const observer = useRef( null )

  const measure = () => {
    if ( box.current ) {
      setHeight( contentHeight( box.current ) )
    }
  }

  const ref = useCallback( node => {
    observer.current?.disconnect()
    observer.current = null
    box.current = node
    if ( node ) {
      observer.current = new ResizeObserver( measure )
      observer.current.observe( node )
    }
  }, [] )

  useLayoutEffect( measure )

  return [ ref, height ]
}

export default function Item( { id, component, children, className } ) {

  const [ ref, height ] = useContentHeight()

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
