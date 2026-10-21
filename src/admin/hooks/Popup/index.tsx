import { useContext } from 'react'

import { Popups } from '../../contexts/Popup/types'
import { PopupContext, PopupContextType } from '../../contexts/Popup'

export default function usePopup<T extends keyof Popups>(): PopupContextType<T> {
  const context = useContext( PopupContext )
  if ( ! context ) {
    throw new Error( 'usePopup must be used within a PopupProvider' )
  }

  return context as PopupContextType<T>
}
