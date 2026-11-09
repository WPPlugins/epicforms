import { useEffect, useState } from 'react'

export type BootState =
  | { status: 'loading' }
  | { status: 'ready' }
  | { status: 'failed', error: Error }

/**
 * Runs the admin's boot (configuration, then add-ons) once and reports where it
 * is, so the page can show a loader or an error instead of rendering nothing.
 * Add-ons can take seconds on a cold cache, and a rejected boot used to leave
 * the page blank for good.
 */
export function useBoot( boot: () => Promise<void> ): BootState {
  const [ state, setState ] = useState<BootState>( { status: 'loading' } )

  useEffect( () => {
    boot().then(
      () => setState( { status: 'ready' } ),
      ( err: unknown ) => {
        const error = err instanceof Error ? err : new Error( String( err ) )
        console.error( 'Epic Forms: the admin failed to load', error )
        setState( { status: 'failed', error } )
      },
    )
  }, [] )

  return state
}
