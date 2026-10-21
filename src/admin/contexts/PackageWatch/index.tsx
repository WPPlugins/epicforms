import React, { createContext } from 'react'
import { useSelector } from 'react-redux'

import {
  getFormFieldComponentAmountsSelector,
  getFormActionComponentAmountsSelector
} from '@epicformbuilder/admin/data'

export type PackageWatchContextType = {
  fields: Record<string, number>
  actions: Record<string, number>
}

type PackageWatchContextProviderProps = {
  children: React.ReactNode
}

const PackageWatchContext = createContext<PackageWatchContextType | null>( null );

const PackageWatchContextProvider = ( { children }: PackageWatchContextProviderProps ) => {
  const fields  = useSelector( getFormFieldComponentAmountsSelector )
  const actions = useSelector( getFormActionComponentAmountsSelector )
  return (
      <PackageWatchContext.Provider value={{ fields, actions }}>
        { children }
      </PackageWatchContext.Provider>
  )
}

export {
  PackageWatchContext,
  PackageWatchContextProvider
}
