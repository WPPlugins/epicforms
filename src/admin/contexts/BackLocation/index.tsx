import React, { createContext, useEffect, useState } from 'react'
import { useLocation } from 'react-router'

export type BackLocationType = {
  from: string,
  to: string,
}

type BackLocationContextType = BackLocationType

type BackLocationContextProviderProps = {
  children: React.ReactNode
}

const BackLocationContext = createContext<BackLocationContextType | null>( null );

const BackLocationContextProvider = ( { children }: BackLocationContextProviderProps ) => {
  const [ location, setLocation ] = useState<BackLocationType>( { from: '/', to: '/' } );

  const currentLocation = useLocation()

  useEffect(() => {
    setLocation( ( prev: BackLocationType ) => ({
      from: prev.to,
      to: currentLocation.pathname + currentLocation.search,
    }))
  }, [ currentLocation.pathname, currentLocation.search ] )

  return (
      <BackLocationContext.Provider value={{ ...location }}>
        { children }
      </BackLocationContext.Provider>
  )
}

export {
  BackLocationContext,
  BackLocationContextProvider
}
