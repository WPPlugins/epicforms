import { useContext } from 'react'

import { FormsListContext, FormsListContextType } from '../../contexts/FormsList'

export default function useFormsList(): FormsListContextType {
  const context = useContext( FormsListContext )
  if ( ! context ) {
    throw new Error( 'useFormsList must be used within a FormsListContextProvider' )
  }

  return context
}
