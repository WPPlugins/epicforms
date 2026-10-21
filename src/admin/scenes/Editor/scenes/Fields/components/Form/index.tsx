import React, { useCallback, useRef } from 'react'
import GridLayout from 'react-grid-layout'
import { useDispatch, useSelector } from 'react-redux'

import './index.css'

import { getComponent, Item } from '@epicformbuilder/admin/editor/components'

import { getFormSelector, saveFormLayout } from '@epicformbuilder/admin/data'

import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import useStep from '@epicformbuilder/admin/hooks/Step'

export default function Form ({ cols }: { cols: number }) {
  const form = useSelector( getFormSelector )
  const dispatch = useDispatch()
  const { sidebar: { settings: { id: selectedElement } }, addField, editField } = useSidebar()
  const { step } = useStep()

  const drag = useRef( false )

  /* LAYOUT ACTIONS */
  const handleLayoutChange = useCallback(
    ( step: number, layout: Record<string, any>[] ) => {
      dispatch( saveFormLayout( step, layout ) )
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
    draggableCancel: '.constructor__dots',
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
      }
      drag.current = false
    }
  }

  const getGridItems = () => {
    return form.steps[ step ].fields.map( ( item: Record<string, any> ) => {
      const Component = getComponent( item.component )
      return (
        <div
          key={ item.id }
          className={ ( item.id === selectedElement ? 'active' : '' ) + ` ${ item.component }` }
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

  return (
    <section className="constructor form-fields-react-grid">
      {/*<Steps />*/}
      <GridLayout { ...gridLayoutProps }>
        { getGridItems() }
      </GridLayout>
      <div className="constructor__add-component tour-add-component" onClick={ e => addField() }>
        <span>Add Field</span>
      </div>
    </section>
  )
}
