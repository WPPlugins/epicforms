import React, { useCallback, useEffect, useRef, useState } from 'react'
import GridLayout from 'react-grid-layout'
import { useDispatch, useSelector } from 'react-redux'

import './index.css'

import { getComponent, Item } from '@epicformbuilder/admin/editor/components'

import { getFormSelector, saveFormLayout, settleFormLayout, replaceForm } from '@epicformbuilder/admin/data'
import Toolbar from '../../../../components/Toolbar'
import { FieldContextMenu } from '../../../../components/Item/components/ComponentActions'
import { scrollWithin } from '../../../../hooks/scrollWithin'
import { overlayShift } from '../../../../data/panels'

import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import useStep from '@epicformbuilder/admin/hooks/Step'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'


export default function Form ({ cols }: { cols: number }) {
  const form = useSelector( getFormSelector )
  const dispatch = useDispatch()
  const { sidebar: { settings: { id: selectedElement } }, editField, close: closeSidebar } = useSidebar()
  const { step, setStep } = useStep()

  const drag = useRef( false )

  /* A right-click on a field selects it and opens its menu at the pointer */
  const [ contextMenu, setContextMenu ] = useState<{ id: string, component: string, x: number, y: number } | null>( null )
  const openContextMenu = ( e: React.MouseEvent, item: Record<string, any> ) => {
    e.preventDefault()
    editField( item.id )
    setContextMenu( { id: item.id, component: item.component, x: e.clientX, y: e.clientY } )
  }

  /* Keep the selected field in view: scrolled to, and slid clear of the settings
     panel when that panel slides over the form's right side (laptops) */
  useEffect( () => {
    const frame = requestAnimationFrame( () => {
      const canvas = document.querySelector( '.form-fields-react-grid' )?.closest( '.editor-wrapper' ) as HTMLElement | null
      if ( ! canvas ) {
        return
      }
      const item = selectedElement ? document.querySelector( '.form-fields-react-grid .react-grid-item.active' ) : null
      const panel = document.querySelector( '.wrapper_editor > .components-panel' )
      const column = canvas.closest( '.slide-part' )
      const current = Number( canvas.dataset.shift ?? 0 )
      let shift = 0
      if ( item && panel && column && 'absolute' === getComputedStyle( panel ).position ) {
        const box = item.getBoundingClientRect()
        shift = overlayShift( box.right + current, panel.getBoundingClientRect().left, box.left + current, column.getBoundingClientRect().left )
      }
      canvas.dataset.shift = String( shift )
      canvas.style.transform = shift ? `translateX(-${ shift }px)` : ''
      scrollWithin( item )
    } )
    return () => cancelAnimationFrame( frame )
  }, [ selectedElement ] )

  /* LAYOUT ACTIONS */
  /* Set when the owner ends a drag or a resize: the grid reports the layout
     that produced right after (in the same call), and that is an edit. Any other
     layout change is the grid settling on its own, around a field the canvas
     re-measured, and is stored without being an edit. Cleared on the next tick,
     so a drag that changed nothing can't make a later settle count. */
  const byOwner = useRef( false )
  const ownerMoved = () => {
    byOwner.current = true
    setTimeout( () => { byOwner.current = false }, 0 )
  }

  const handleLayoutChange = useCallback(
    ( step: number, layout: Record<string, any>[] ) => {
      dispatch( byOwner.current ? saveFormLayout( step, layout ) : settleFormLayout( step, layout ) )
    },
    [dispatch]
  )
  /* END LAYOUT ACTIONS */

  const gridLayoutProps = {
    cols,
    width: 755,
    autoSize: true,
    layout: form.steps[step].layout,
    verticalCompact: true,
    compactType: 'vertical',
    rowHeight: 5,
    margin: [0, 0],
    containerPadding: [0, 0],
    draggableCancel: '.toolbar__button, .toolbar__more',
    // resizeHandles: ['s', 'w', 'e', 'n', 'se'],
    onLayoutChange: (layout: Record<string, any>[]) => {
      /*
      we do not use all the properties of react-grid-layout layout
      object properties, we use only a small subset of those, so to
      determine if we really need to update the layout we will compare
      those manually one by one
      the only properties we are using:
      {
        h: 31
        i: "bd8814d7-7d33-465b-baea-72930be3c661"
        minH: 31
        w: 24
        x: 0
        y: 0
      }
       */
      const skipUpdate = form.steps[step].layout.reduce((acc: boolean, item: Record<string, any>, i: number) => {
        /*
        * Adding condition to check if layout for the item is defined,
        * because in case we delete component the new layout we receive
        * has no more item present in it,
        * e.g. item.i we have deleted has no layout record so when we check
        * the difference between layouts we get Error of undefined index access
        * attempt
        *
        * so we add `&& (typeof layout[i] !== 'undefined')` which tells that
        * there is a difference between layouts and we should update the database
        */
        acc = acc && (typeof layout[i] !== 'undefined') && item.i === layout[i].i && item.x === layout[i].x && item.y === layout[i].y && item.w === layout[i].w && item.h === layout[i].h && item.minH === layout[i].minH
        return acc
      }, true)
      if ( ! skipUpdate ) {
        handleLayoutChange( step, layout.map( l => ( ( { i, x, y, w, h, minH } ) => ( { i, x, y, w, h, minH } ) )( l ) ) )
      }
    },
    onBreakpointChange: (breakpoint: number, cols: number) => {
      /* TODO: add recalculation of grid layout item heights for when breakpoint changes */
    },
    onDrag: () => {
      if ( ! drag.current ) {
        drag.current = true
      }
    },
    onDragStop: ( layout: Record<string, any>[], oldItem: Record<string, any>, newItem: Record<string, any> ) => {
      // this is a click event
      if ( ! drag.current ) {
        editField( newItem.i )
      } else {
        ownerMoved()
      }
      drag.current = false
    },
    onResizeStop: ownerMoved
  }

  const getGridItems = () => {
    return form.steps[ step ].fields.map( ( item: Record<string, any> ) => {
      const Component = getComponent( item.component )
      return (
        <div
          key={ item.id }
          data-field-id={ item.id }
          className={ ( item.id === selectedElement ? 'active' : '' ) + ` ${ item.component }` }
          onContextMenu={ e => openContextMenu( e, item ) }
        >
          <Item
            className="constructor__component"
            id={ item.id }
            component={ item.component }
          >
            <div className="constructor__component-overlay"/>
            <Component { ...item } />
          </Item>
        </div>
      )
    })
  }

  /* A pinned part's Header (above the grid) or Footer (below it), framed like
     a field: clicking selects it and opens its Settings. */
  /* Delete from a pinned part's three-dots menu: the part may reshape the rest
     of the form first (onRemove), then the component itself is dropped. */
  const removePinned = ( item: Record<string, any> ) => {
    const part = PluginsLoader.getEditorPart( item.component )
    const next = part?.onRemove ? part.onRemove( form, item ) : form
    closeSidebar()
    dispatch( replaceForm( { ...next, pinned: ( next.pinned ?? form.pinned ?? [] ).filter( ( p: Record<string, any> ) => p.id !== item.id ) } ) )
  }

  const pinnedRegion = ( region: 'Header' | 'Footer' ) => ( form.pinned ?? [] ).map( ( item: Record<string, any> ) => {
    const Region = PluginsLoader.getEditorPart( item.component )?.[ region ]
    return Region
      ? (
        <div
          key={ `${ region }-${ item.id }` }
          className={ 'constructor__pinned constructor__pinned_' + region.toLowerCase() + ( item.id === selectedElement ? ' active' : '' ) }
          onClick={ () => editField( item.id ) }
        >
          { 'Header' === region && <Toolbar onDelete={ () => removePinned( item ) }/> }
          <Region item={ item } form={ form } step={ step } setStep={ setStep } openSettings={ () => editField( item.id ) }/>
        </div>
      )
      : null
  } )

  return (
    <section className="constructor form-fields-react-grid">
      { pinnedRegion( 'Header' ) }
      <GridLayout { ...gridLayoutProps }>
        { getGridItems() }
      </GridLayout>
      { pinnedRegion( 'Footer' ) }
      { contextMenu && form.steps[ step ].fields.some( ( f: Record<string, any> ) => f.id === contextMenu.id ) && (
        <FieldContextMenu key={ `${ contextMenu.id }-${ contextMenu.x }-${ contextMenu.y }` } { ...contextMenu } onClose={ () => setContextMenu( null ) }/>
      ) }
    </section>
  )
}
