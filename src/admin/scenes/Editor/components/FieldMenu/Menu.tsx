import React, { forwardRef, useEffect, useImperativeHandle, useLayoutEffect, useRef, type CSSProperties, type ReactNode, type RefObject } from 'react'

import { nextItem } from './placement'

import './index.css'

interface Props {
  open: boolean
  onClose: () => void
  /* The element that toggles the menu: a press on it is not "outside" */
  ignore?: RefObject<HTMLElement | null>
  /* A menu placed at the pointer closes when the page scrolls or resizes under it */
  closeOnScroll?: boolean
  className?: string
  style?: CSSProperties
  children?: ReactNode
}

/* Core's own entries are buttons; add-on entries may be anchors */
const ENTRIES = 'a, button'
const enabled = ( el: Element ) => ! ( el as HTMLButtonElement ).disabled && 'true' !== el.getAttribute( 'aria-disabled' )

/**
 * A field's menu: a list of entries (`a` or `button`, core's and add-ons'),
 * keyboard-driven like a desktop menu. It focuses its first entry when it
 * opens, moves with the arrow keys, Home and End, and closes on Escape, on
 * a press outside it, and once an entry is chosen (after that entry runs,
 * even an entry that stops its click from bubbling).
 */
const Menu = forwardRef<HTMLDivElement | null, Props>( function Menu( { open, onClose, ignore, closeOnScroll = false, className = '', style, children }, ref ) {
  const menu = useRef<HTMLDivElement | null>( null )
  useImperativeHandle( ref, () => menu.current as HTMLDivElement )

  const close = useRef( onClose )
  close.current = onClose

  const entries = () => [ ...( menu.current?.querySelectorAll( ENTRIES ) ?? [] ) ].filter( enabled ) as HTMLElement[]

  /* Add-ons render plain anchors: give every entry its menu role on each render */
  useLayoutEffect( () => {
    menu.current?.querySelectorAll( ENTRIES ).forEach( el => {
      el.setAttribute( 'role', 'menuitem' )
      el.setAttribute( 'tabindex', '-1' )
    } )
  } )

  useEffect( () => {
    if ( open ) {
      entries()[ 0 ]?.focus()
    }
  }, [ open ] )

  useEffect( () => {
    if ( ! open ) {
      return undefined
    }
    const inside = ( target: EventTarget | null ) => target instanceof Node && (
      !! menu.current?.contains( target ) || !! ignore?.current?.contains( target )
    )
    const onPress = ( e: MouseEvent ) => {
      if ( ! inside( e.target ) ) {
        close.current()
      }
    }
    const onMove = ( e: Event ) => {
      if ( ! inside( e.target ) ) {
        close.current()
      }
    }
    const onBlur = () => close.current()

    document.addEventListener( 'mousedown', onPress, true )
    if ( closeOnScroll ) {
      window.addEventListener( 'scroll', onMove, true )
      window.addEventListener( 'resize', onBlur )
      window.addEventListener( 'blur', onBlur )
    }
    return () => {
      document.removeEventListener( 'mousedown', onPress, true )
      window.removeEventListener( 'scroll', onMove, true )
      window.removeEventListener( 'resize', onBlur )
      window.removeEventListener( 'blur', onBlur )
    }
  }, [ open, closeOnScroll, ignore ] )

  const onKeyDown = ( e: React.KeyboardEvent ) => {
    if ( 'Escape' === e.key ) {
      /* Only the menu closes: the editor's own Escape would deselect the field */
      e.preventDefault()
      e.stopPropagation()
      onClose()
      return
    }
    const list = entries()
    const next = nextItem( list.indexOf( document.activeElement as HTMLElement ), e.key, list.length )
    if ( null !== next ) {
      e.preventDefault()
      e.stopPropagation()
      list[ next ].focus()
    }
  }

  /*
   * Capture phase, as the entry's own handler may stop the click. The close
   * waits for the click to finish: React flushes updates between the capture
   * and bubble listeners, and a menu that leaves the page on close (the
   * right-click menu) would be gone before the entry's onClick ran.
   */
  const onClickCapture = ( e: React.MouseEvent ) => {
    const entry = ( e.target as Element ).closest?.( ENTRIES )
    if ( entry && menu.current?.contains( entry ) && enabled( entry ) ) {
      setTimeout( () => close.current(), 0 )
    }
  }

  return (
    <div
      ref={ menu }
      role="menu"
      className={ 'field-menu ' + className }
      style={ style }
      hidden={ ! open }
      onKeyDown={ onKeyDown }
      onClickCapture={ onClickCapture }
      onContextMenu={ e => e.preventDefault() }
    >
      { children }
    </div>
  )
} )

export default Menu
