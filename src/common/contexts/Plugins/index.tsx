import React, { createContext } from 'react'

import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'

export type PluginsContextType = {
  getPlugin: ( name: string )    => any | null,
  pluginExists: ( name: string ) => boolean,
  loadError: ( name: string )    => Error | null,
}

type PluginsContextProviderProps = {
  children: React.ReactNode
}

const PluginsContext = createContext<PluginsContextType | null>( null )

const PluginsContextProvider = ( { children }: PluginsContextProviderProps ) => {
  return (
      <PluginsContext.Provider value={ {
        getPlugin: PluginsLoader.getPlugin.bind( PluginsLoader ),
        pluginExists: PluginsLoader.pluginExists.bind( PluginsLoader ),
        loadError: PluginsLoader.loadError.bind( PluginsLoader )
      } }>
        { children }
      </PluginsContext.Provider>
  )
}

export {
  PluginsContext,
  PluginsContextProvider,
}
