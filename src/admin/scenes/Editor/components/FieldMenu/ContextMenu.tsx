import React, { useLayoutEffect, useRef, useState, type ReactNode } from 'react'
import { createPortal } from 'react-dom'

import Menu from './Menu'
import { menuPosition } from './placement'
import { DuplicateSVG, TrashSVG } from '../Toolbar/icons'

interface Props {
  /* The pointer, in window coordinates */
  x: number
  y: number
  canDuplicate: boolean
  onDuplicate: () => void
  onDelete: () => void
  onClose: () => void
  /* Add-on entries (AddonFieldActions) */
  children?: ReactNode
}

/**
 * The menu a right-click on a canvas field opens at the pointer: Duplicate
 * and Delete, then the add-on entries the toolbar's More menu lists. It is
 * drawn into the editor's root, not the canvas: the canvas may be slid
 * sideways (a transform), which would carry a fixed-position menu with it.
 */
export default function ContextMenu( { x, y, canDuplicate, onDuplicate, onDelete, onClose, children = null }: Props ) {
  const menu = useRef<HTMLDivElement | null>( null )
  const [ place, setPlace ] = useState( { left: x, top: y } )

  /* Before paint: flip it back into the window if it would run off an edge */
  useLayoutEffect( () => {
    const box = menu.current?.getBoundingClientRect()
    setPlace( menuPosition(
      { x, y },
      { width: box?.width ?? 0, height: box?.height ?? 0 },
      { width: window.innerWidth, height: window.innerHeight },
    ) )
  }, [ x, y ] )

  const root = document.getElementById( 'epicforms' ) ?? document.body

  return createPortal(
    <Menu ref={ menu } open onClose={ onClose } closeOnScroll className="field-menu_context" style={ { left: place.left, top: place.top } }>
      <button type="button" disabled={ ! canDuplicate } title={ canDuplicate ? undefined : 'This form can’t have another one' } onClick={ onDuplicate }>
        <DuplicateSVG/>Duplicate
      </button>
      <button type="button" onClick={ onDelete }>
        <TrashSVG/>Delete
      </button>
      <div className="field-menu__addons">{ children }</div>
    </Menu>,
    root,
  )
}
