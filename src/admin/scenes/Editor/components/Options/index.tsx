import React, { useRef } from 'react'
import {useDispatch, useSelector} from 'react-redux'
import {
  DndContext,
  closestCenter,
  PointerSensor,
  useSensor,
  useSensors,
  DragEndEvent,
  DragStartEvent,
  UniqueIdentifier,
  DragOverlay
} from '@dnd-kit/core'
import { SortableContext, arrayMove, verticalListSortingStrategy, useSortable } from '@dnd-kit/sortable'
import { CSS } from '@dnd-kit/utilities'

import Option from './components/Option'
import { updateComponentProperties, updateComponentProperty } from '@epicformbuilder/admin/data'
import { getComponentSettings } from '../../../../../../data/form/reducer'
import useStep from '../../../../../../../../hooks/Step'

export type OptionsType = 'checkbox' | 'radio'

type OptionsProps = {
  id: string
  options: string[]
  defaults: string[]
  type: OptionsType
}

type SortableElementProps = {
  id: number
  value: string
  handleOptionChange: ( event: React.ChangeEvent<HTMLInputElement> ) => void
  handleOptionRemove: ( event: React.MouseEvent<HTMLDivElement> ) => void
  handleOptionCheckbox: ( value: string ) => void
  handleOptionRadio: ( value: string ) => void
  type: OptionsType
  checked: boolean
}

export type SortableStyle = {
  transform?: string
  transition?: string
}

type AddOptionProps = {
  id: string
  options: string[]
}

const SortableElement = ({
  id,
  value,
  handleOptionChange,
  handleOptionRemove,
  handleOptionCheckbox,
  handleOptionRadio,
  type,
  checked
}: SortableElementProps) => {
  const {
    attributes,
    setNodeRef,
    transform,
    transition,
  } = useSortable({ id })

  const style: SortableStyle = {
    transform: CSS.Transform.toString( transform ),
    transition,
  }

  return (
      <Option
          id={ id }
          value={ value }
          type={ type }
          checked={ checked }
          handleOptionChange={ handleOptionChange }
          handleOptionRemove={ handleOptionRemove }
          handleOptionCheckbox={ handleOptionCheckbox }
          handleOptionRadio={ handleOptionRadio }
          ref={ setNodeRef }
          style={ style }
          { ...attributes }
      />
  )
}

export default function Options( { id, options, defaults, type }: OptionsProps ) {
  const activeId: React.RefObject<UniqueIdentifier | null> = useRef( null )
  const dispatch = useDispatch()
  const sensors = useSensors(
    useSensor(PointerSensor)
  )

  function handleSortStart( { active }: DragStartEvent ) {
    activeId.current = active.id
  }

  function handleSortEnd({ active, over }: DragEndEvent) {
    activeId.current = null
    if ( active.id !== over?.id ) {
      dispatch( updateComponentProperty( id, 'options', arrayMove( options, active.id as number, over?.id as number ) ) )
    }
  }

  function handleOptionChange(optionIndex: number) {
    return (event: React.ChangeEvent<HTMLInputElement>) => {
      const oldValue = options[optionIndex]
      const newValue = event.target.value
      dispatch(updateComponentProperties(
        id,
        {
          options: options.map((item,index) => {
            if (index === optionIndex) return newValue
            return item
          }),
          defaults: defaults.map(item => {
            if (item === oldValue) return newValue
            return item
          })
        }
      ))
    }
  }

  function handleOptionRemove(optionIndex: number) {
    return ( event: React.MouseEvent<HTMLDivElement> ) => {
      const value = options[optionIndex]
      dispatch(updateComponentProperties(
        id,
        {
          options: options.filter((item, index) => index !== optionIndex),
          defaults: defaults.filter(item => item !== value)
        }
      ))
    }
  }

  function handleOptionCheckbox(value: string) {
    const exists = -1 < defaults.indexOf(value)
    dispatch(updateComponentProperty(
      id,
      'defaults',
      exists
        ? defaults.filter(item => item !== value)
        : defaults.map(item => item).concat([value])
    ))
  }

  function handleOptionRadio( value: string ) {
    dispatch(updateComponentProperty(
      id,
      'defaults',
      [value]
    ))
  }

  return (
    <>
      <DndContext
        sensors={ sensors }
        collisionDetection={ closestCenter }
        onDragStart={ handleSortStart }
        onDragEnd={ handleSortEnd }
      >
        <SortableContext
          items={ options.map((value, index) => index) }
          strategy={ verticalListSortingStrategy }
        >
          <ul className="component-settings-options">
            {options.map((value, index) =>
              <SortableElement
                key={ index }
                id={ index }
                value={ value }
                handleOptionChange={ handleOptionChange(index) }
                handleOptionRemove={ handleOptionRemove(index) }
                handleOptionCheckbox={ handleOptionCheckbox }
                handleOptionRadio={ handleOptionRadio }
                type={ type }
                checked={ -1 < defaults.indexOf(value) }
              />
            )}
          </ul>
        </SortableContext>
        <DragOverlay>
          {
            activeId.current &&
              <Option
                  id={ activeId.current as number }
                  value={ options[activeId.current as number] }
                  handleOptionChange={ () => {} }
                  handleOptionRemove={ () => {} }
                  handleOptionCheckbox={ () => {} }
                  handleOptionRadio={ () => {} }
                  type={ type }
                  checked={ -1 < defaults.indexOf(options[activeId.current as number]) } />
          }
        </DragOverlay>
      </DndContext>

      <AddOption id={ id } options={ options } />
    </>
  )
}

function AddOption({ id, options }: AddOptionProps) {

  const dispatch = useDispatch()

  const inputRef = useRef<HTMLInputElement>( null )

  const addOption = (event: React.MouseEvent<HTMLDivElement>) => {
    event.preventDefault()
    if ( inputRef.current ) {
      dispatch( updateComponentProperty( id,'options', options.concat( [inputRef.current.value] ) ) )
    }
  }

  return (
      <div className="component-settings__row component-settings__row_option">
        <input
          ref={ inputRef }
          type="text"
          className="input-default input-default_dark component-settings__input component-settings__input_add"
        />
        <div
          className="component-settings__add-input"
          onClick={ addOption }
        />
      </div>
  )
}