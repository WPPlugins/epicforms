import React, { Fragment, useEffect, useMemo, useRef, useState } from 'react'
import { createPortal } from 'react-dom'
import { useDispatch, useSelector } from 'react-redux'

import { getFormSelector, replaceForm } from '@epicformbuilder/admin/data'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import useStep from '@epicformbuilder/admin/hooks/Step'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'

import { getIcon } from '../icons'
import { componentLabel } from '../componentLabel'
import { outline, stepMover, type OutlineRow } from '../../data/outline'
import useRowDrag from './useRowDrag'

import './index.css'

/* How long a moved row (and its field, on the canvas) stays highlighted */
const FLASH_MS = 1600

/* The field on the canvas, to point at it from its row */
const canvasField = ( id: string ) =>
  document.querySelector<HTMLElement>( `.form-fields-react-grid [data-field-id="${ id.replace( /["\\]/g, '\\$&' ) }"]` )

const Chevron = () => (
  <svg className="form-outline__chevron" viewBox="0 0 10 10" aria-hidden="true" focusable="false">
    <path d="M3.5 2 6.5 5 3.5 8" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"/>
  </svg>
)

function RowContent ( { row }: { row: OutlineRow } ) {
  const Icon = getIcon( row.component )
  return (
    <>
      <span className="form-outline__icon" aria-hidden="true"><Icon/></span>
      <span className="form-outline__label">
        <span className={ 'form-outline__name' + ( row.ghost ? ' form-outline__name_ghost' : '' ) }>{ row.name }</span>
        { row.required && <span className="form-outline__required" aria-label="required">*</span> }
      </span>
      <span className="form-outline__type">{ row.type }</span>
    </>
  )
}

/**
 * The right-hand panel on the Fields tab while nothing is selected: every
 * field on the form, step by step, in the canvas's reading order. A click
 * selects a field (and shows its step); with an add-on that moves fields
 * between steps (`EditorPart.moveFieldToStep`), rows drag onto other steps.
 */
export default function FormOutline () {
  const form = useSelector( getFormSelector )
  const dispatch = useDispatch()
  const { step, setStep } = useStep()
  const { editField } = useSidebar()
  const root = useRef<HTMLDivElement | null>( null )

  const steps = useMemo( () => outline( form, componentLabel ), [ form ] )
  const move = useMemo( () => stepMover( form, name => PluginsLoader.getEditorPart( name ) ), [ form ] )
  const multi = steps.length > 1
  const count = steps.reduce( ( n, s ) => n + s.rows.length, 0 )

  /* The canvas's step is always open */
  const [ open, setOpen ] = useState<Set<number>>( () => new Set( [ step ] ) )
  useEffect( () => setOpen( o => ( o.has( step ) ? o : new Set( o ).add( step ) ) ), [ step ] )

  const [ flash, setFlash ] = useState<string | null>( null )
  useEffect( () => {
    if ( ! flash ) {
      return undefined
    }
    const field = canvasField( flash )
    field?.classList.add( 'form-outline-flash' )
    const timer = setTimeout( () => setFlash( null ), FLASH_MS )
    return () => {
      clearTimeout( timer )
      field?.classList.remove( 'form-outline-flash' )
    }
  }, [ flash ] )

  const { drag, ghost, onPointerDown, clickAllowed } = useRowDrag( {
    form, move, open, setOpen, root,
    onDrop: ( next, id ) => {
      dispatch( replaceForm( next ) )
      setFlash( id )
    },
  } )

  /* Point at the row's field on the canvas while the row is hovered or focused */
  const pointed = useRef<HTMLElement | null>( null )
  const point = ( id: string | null ) => {
    pointed.current?.classList.remove( 'form-outline-hover' )
    pointed.current = id ? canvasField( id ) : null
    pointed.current?.classList.add( 'form-outline-hover' )
  }
  useEffect( () => () => point( null ), [] )
  useEffect( () => { drag && point( null ) }, [ Boolean( drag ) ] )

  const toggle = ( n: number ) => setOpen( o => {
    const next = new Set( o )
    next.has( n ) ? next.delete( n ) : next.add( n )
    return next
  } )

  const select = ( id: string, n: number ) => {
    if ( ! clickAllowed() ) {
      return
    }
    point( null )
    setStep( n )
    editField( id )
  }

  const dragged = drag && steps.flatMap( s => s.rows ).find( r => r.id === drag.id )

  const rowClass = ( s: number, i: number, length: number, id: string ) => {
    const line = drag?.line?.step === s ? drag.line.index : -1
    return 'form-outline__row'
      + ( line === i ? ' form-outline__row_line-before' : '' )
      + ( line === length && i === length - 1 ? ' form-outline__row_line-after' : '' )
      + ( drag?.id === id ? ' form-outline__row_source' : '' )
      + ( flash === id ? ' form-outline__row_flash' : '' )
  }

  return (
    <div
      ref={ root }
      className={ 'components-panel-content form-outline'
        + ( move ? ' form-outline_movable' : '' )
        + ( drag ? ' form-outline_dragging' : '' )
        + ( drag?.refused ? ' form-outline_refused' : '' ) }
    >
      <div className="components-panel__section">
        <div className="components-panel__title">Form</div>
        <div className="components-panel__subtitle">
          { 1 === count ? '1 field' : `${ count } fields` }{ multi ? ` on ${ steps.length } steps` : '' }
        </div>
      </div>

      { steps.map( s => (
        <Fragment key={ s.index }>
          { multi && (
            <button
              type="button"
              className={ 'form-outline__step'
                + ( s.index === step ? ' form-outline__step_current' : '' )
                + ( drag?.spring === s.index ? ' form-outline__step_spring' : '' ) }
              data-outline-step={ s.index }
              aria-expanded={ open.has( s.index ) }
              onClick={ () => toggle( s.index ) }
            >
              <Chevron/>
              <span className="form-outline__step-title">{ s.title }</span>
              { s.index === step && <span className="form-outline__here">On the canvas</span> }
              <span className="form-outline__count">{ s.rows.length }</span>
            </button>
          ) }
          <ul
            className={ 'form-outline__list' + ( drag?.line?.step === s.index && ! s.rows.length ? ' form-outline__list_line' : '' ) }
            data-outline-list={ s.index }
            hidden={ multi && ! open.has( s.index ) }
          >
            { s.rows.map( ( row, i ) => (
              <li key={ row.id } data-outline-row={ row.id } className={ rowClass( s.index, i, s.rows.length, row.id ) }>
                <button
                  type="button"
                  className="form-outline__item"
                  onClick={ () => select( row.id, s.index ) }
                  onPointerDown={ onPointerDown( row.id ) }
                  onMouseEnter={ () => ! drag && s.index === step && point( row.id ) }
                  onMouseLeave={ () => point( null ) }
                  onFocus={ () => s.index === step && point( row.id ) }
                  onBlur={ () => point( null ) }
                >
                  <RowContent row={ row }/>
                </button>
              </li>
            ) ) }
            { ! s.rows.length && <li className="form-outline__empty">No fields on this step</li> }
          </ul>
        </Fragment>
      ) ) }

      <div className="components-panel__tip">
        { move
          ? 'Click a field here or on the form to edit it. Drag it onto another step to move it there.'
          : 'Click a field here or on the form to edit it.' }
      </div>

      { dragged && createPortal(
        <div ref={ ghost } className="form-outline__ghost" aria-hidden="true"><RowContent row={ dragged }/></div>,
        document.getElementById( 'epicforms' ) ?? document.body,
      ) }
    </div>
  )
}
