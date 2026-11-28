import React, { useEffect, useState } from 'react'
import { sectionDomId } from './sections'
import { scrollWithin } from '../../hooks/scrollWithin'

/* The General tab's list of sections: it stays in place, scrolls to a section
   on click, and marks the section in view. */
export default function SectionNav( { sections } ) {
  const [ current, setCurrent ] = useState( sections[ 0 ]?.id ?? '' )

  useEffect( () => {
    if ( 'function' !== typeof window.IntersectionObserver ) {
      return
    }
    const observer = new IntersectionObserver( entries => {
      const visible = entries.filter( e => e.isIntersecting ).sort( ( a, b ) => a.boundingClientRect.top - b.boundingClientRect.top )
      if ( visible[ 0 ] ) setCurrent( visible[ 0 ].target.id.replace( 'general-section-', '' ) )
    }, { rootMargin: '0px 0px -60% 0px' } )
    sections.forEach( ( { id } ) => {
      const el = document.getElementById( sectionDomId( id ) )
      el && observer.observe( el )
    } )
    return () => observer.disconnect()
  }, [ sections.map( s => s.id ).join( ',' ) ] )

  const go = id => () => {
    setCurrent( id )
    scrollWithin( document.getElementById( sectionDomId( id ) ), 'start', 'smooth' )
  }

  return (
    <nav className="general-nav" aria-label="General settings sections">
      { sections.map( ( { id, title } ) => (
        <button type="button" key={ id } className={ 'general-nav__link' + ( id === current ? ' general-nav__link_current' : '' ) } aria-current={ id === current ? 'true' : undefined } onClick={ go( id ) }>
          { title }
        </button>
      ) ) }
    </nav>
  )
}
