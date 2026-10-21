import React, { createContext, useState } from 'react'

import { AnyPopup, Popups, PopupTypes } from './types'

export type PopupContextType<T extends keyof Popups = keyof Popups> = {
  popup: Popups[T],
  openPopup: <K extends keyof Popups>( config: Popups[K] ) => void,
  closePopup: () => void,
}

type PopupContextProviderProps = {
  children: React.ReactNode
}

const PopupContext = createContext<PopupContextType<PopupTypes> | null>( null );

const PopupContextProvider = ( { children }: PopupContextProviderProps ) => {
  const [ popup, setPopup ] = useState<AnyPopup>({ type: 'none', alias: '', title: '' });

  const openPopup = <K extends keyof Popups>( config: Popups[K] ) => {
    setPopup( config );
  }

  const closePopup = () => {
    setPopup({ type: 'none', alias: '', title: '' });
  }

  return (
    <PopupContext.Provider value={{ popup, openPopup, closePopup }}>
      { children }
    </PopupContext.Provider>
  )
}

export {
  PopupContext,
  PopupContextProvider
}
