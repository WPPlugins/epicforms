import React, { useRef } from 'react'
import { useDispatch } from 'react-redux'
import { ICountry } from 'country-state-city'
import {
  DndContext,
  DragOverlay,
  closestCenter,
  PointerSensor,
  useSensor,
  useSensors,
  DragStartEvent, DragEndEvent, UniqueIdentifier
} from '@dnd-kit/core'
import { SortableContext, useSortable, arrayMove, verticalListSortingStrategy } from '@dnd-kit/sortable'
import { CSS } from '@dnd-kit/utilities'

import { updateComponentProperties, updateComponentProperty } from '@epicformbuilder/admin/data'

type CountryOptionsProps = {
  id: string
  options: ICountry[]
  defaults: ICountry[]
}
export default function CountryOptions({ id, options, defaults }: CountryOptionsProps) {

  const activeId: React.RefObject<UniqueIdentifier | null> = useRef( null )
  const dispatch = useDispatch()
  const sensors = useSensors(
    useSensor( PointerSensor )
  )

  function handleSortStart( { active }: DragStartEvent ) {
    activeId.current = active.id
  }

  function handleSortEnd( { active, over }: DragEndEvent ) {
    activeId.current = null
    if ( active.id !== over?.id ) {
      dispatch( updateComponentProperty( id, 'options', arrayMove( options, active.id as number, over?.id as number ) ) )
    }
  }

  function handleOptionRemove( optionIndex: number ) {
    return ( event: React.MouseEvent<HTMLDivElement> ) => {
      event.preventDefault()
      const value = options[optionIndex]
      dispatch( updateComponentProperties(
        id,
        {
          options: options.filter( ( item, index ) => index !== optionIndex ),
          defaults: defaults.filter( item => item.isoCode !== value.isoCode )
        }
      ))
    }
  }

  function handleOptionRadio( value: ICountry ) {
    dispatch( updateComponentProperty( id, 'defaults', [value] ) )
  }

  return (
    <DndContext
      sensors={ sensors }
      collisionDetection={ closestCenter }
      onDragStart={ handleSortStart }
      onDragEnd={ handleSortEnd }
    >
      <SortableContext
        items={ options.map( ( option, index ) => index ) }
        strategy={ verticalListSortingStrategy }
      >
        <div className="component-settings-options__country-scroll">
          <ul className="component-settings-options">
            { options.map((value, index) =>
              <SortableElement
                key={ index }
                id={ index }
                value={ value }
                handleOptionRemove={ handleOptionRemove( index ) }
                handleOptionRadio={ handleOptionRadio }
                checked={ -1 < defaults.indexOf( value ) }
              />
            ) }
          </ul>
        </div>
      </SortableContext>
      <DragOverlay>
        {
          activeId.current &&
            <SortableElement
              id={ activeId.current as number }
              value={ options[activeId.current as number] }
              handleOptionRemove={ handleOptionRemove( activeId.current as number ) }
              handleOptionRadio={ handleOptionRadio }
              checked={ -1 < defaults.indexOf( options[activeId.current as number] ) }
            />
        }
      </DragOverlay>
    </DndContext>
  )
}

type SortableElementProps = {
  id: number
  value: ICountry
  handleOptionRemove: ( e: React.MouseEvent<HTMLDivElement> ) => void
  handleOptionRadio: ( value: ICountry ) => void
  checked: boolean
}

const SortableElement = ( { id, value, handleOptionRemove, handleOptionRadio, checked }: SortableElementProps ) => {
  const {
    listeners,
    setNodeRef,
    setActivatorNodeRef,
    transform,
    transition,
  } = useSortable({ id })

  const style = {
    transform: CSS.Transform.toString( transform ),
    transition,
  }

  return (
      <li ref={ setNodeRef } style={ style } className="component-settings-options-item">
        <div className="component-settings__row component-settings__row_option">
          <div ref={ setActivatorNodeRef } { ...listeners } className="component-settings__move-row" />
          <div className="component-settings__title-container">
            { value.flag } { value.name }
          </div>
          <div className="constructor__radio-container component-settings__radio-container">
            <input
                className="custom-radio"
                type="radio"
                name="radio"
                checked={ checked }
                onChange={ e => handleOptionRadio( value ) }
            />
            <label/>
          </div>
          <div
              className="component-settings__del-input"
              onClick={ handleOptionRemove }
          />
        </div>
      </li>
  )
}
