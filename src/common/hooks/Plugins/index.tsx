import { useContext } from 'react'

import { PluginsContext, PluginsContextType } from '@epicformbuilder/common/contexts/Plugins'

export default function usePlugins(): PluginsContextType {
  const context = useContext( PluginsContext )
  if ( ! context ) {
    throw new Error( 'usePlugins must be used within a PluginsContextProvider' )
  }

  return context
}
