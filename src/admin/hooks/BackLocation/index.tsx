import { useContext } from 'react'

import { BackLocationType, BackLocationContext } from '../../contexts/BackLocation'

type BackLocationHookType = BackLocationType

export default function useBackLocation(): BackLocationHookType {
    const context = useContext( BackLocationContext )
    if ( ! context ) {
        throw new Error( 'useBackLocation must be used within the BackLocationProvider' )
    }

    return {
        ...context,
    }
}
