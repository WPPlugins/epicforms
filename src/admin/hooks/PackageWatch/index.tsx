import { useContext } from 'react'

import { PackageWatchContext, PackageWatchContextType } from '../../contexts/PackageWatch'

export default function usePackageWatch(): PackageWatchContextType {
  const context = useContext( PackageWatchContext )
  if ( ! context ) {
    throw new Error( 'usePackageWatch must be used within a PackageWatchContextProvider' )
  }

  return context
}
