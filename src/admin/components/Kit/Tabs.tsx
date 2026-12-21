import React, { KeyboardEvent, ReactNode, useRef } from 'react'
import Count from './Count'

export interface KitTab {
  id: string
  label: string
  count?: number | null
  tone?: 'red' | 'grey'
}

/**
 * A tab bar: the active tab is underlined in red, a count of 0 isn't shown,
 * and `extra` sits on the right of the bar.
 *
 * One tab stop, as WAI-ARIA tabs: only the active tab (the first when none
 * is) is in the Tab order; Left/Right move to the previous/next tab and
 * wrap, Home/End go to the first/last, and the tab moved to is opened.
 *
 * @since 1.7.0
 */
export default function Tabs ( { tabs, active, onChange, extra }: { tabs: KitTab[], active: string, onChange: ( id: string ) => void, extra?: ReactNode } ) {
  const refs = useRef<Array<HTMLButtonElement | null>>( [] )
  const focusable = tabs.some( tab => tab.id === active ) ? active : tabs[ 0 ]?.id

  const onKeyDown = ( event: KeyboardEvent<HTMLButtonElement>, index: number ) => {
    const last = tabs.length - 1
    const moves: Record<string, number> = {
      ArrowRight: index === last ? 0 : index + 1,
      ArrowLeft: 0 === index ? last : index - 1,
      Home: 0,
      End: last,
    }
    const target = moves[ event.key ]

    if ( undefined === target ) {
      return
    }

    event.preventDefault()
    refs.current[ target ]?.focus()
    onChange( tabs[ target ].id )
  }

  return (
    <div className="ef-tabs">
      <div className="ef-tabs__list" role="tablist">
        { tabs.map( ( tab, index ) => (
          <button
            key={ tab.id }
            ref={ el => { refs.current[ index ] = el } }
            type="button"
            role="tab"
            aria-selected={ tab.id === active }
            tabIndex={ tab.id === focusable ? 0 : -1 }
            className={ 'ef-tab' + ( tab.id === active ? ' ef-tab--on' : '' ) }
            onClick={ () => onChange( tab.id ) }
            onKeyDown={ event => onKeyDown( event, index ) }
          >
            { tab.label }
            <Count value={ tab.count ?? 0 } tone={ tab.tone } />
          </button>
        ) ) }
      </div>
      { extra ? <div className="ef-tabs__extra">{ extra }</div> : null }
    </div>
  )
}
