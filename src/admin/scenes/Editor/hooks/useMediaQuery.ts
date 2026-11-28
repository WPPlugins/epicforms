import { useEffect, useState } from 'react'

/** Whether a CSS media query matches, following the window as it resizes. */
export function useMediaQuery ( query: string ): boolean {
  const read = () => 'function' === typeof window.matchMedia && window.matchMedia( query ).matches
  const [ matches, setMatches ] = useState( read )

  useEffect( () => {
    if ( 'function' !== typeof window.matchMedia ) {
      return
    }
    const list = window.matchMedia( query )
    const onChange = () => setMatches( list.matches )
    onChange()
    list.addEventListener( 'change', onChange )
    return () => list.removeEventListener( 'change', onChange )
  }, [ query ] )

  return matches
}
