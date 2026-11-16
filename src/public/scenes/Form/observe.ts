import { useCallback, useEffect, useMemo, useRef } from 'react'
import type { FormChangeContext, PublicPart } from '../../../common/types/addon'

interface FormMethods {
  watch: ( callback: ( values: Record<string, unknown> ) => void ) => { unsubscribe: () => void }
  getValues: () => Record<string, unknown>
}

/**
 * Runs `change` (which resets the answers) and moves the form to `toStep`
 * without telling the add-ons. The caller still sets the step itself.
 */
export type Silently = ( change: () => void, toStep: number ) => void

/**
 * What the form uses to keep its own changes from the add-ons:
 * - `silently` runs a change (the reset) unreported;
 * - `hold` stops reporting the answers' changes from the moment a send
 *   succeeds (the File field empties itself then, before the reset);
 * - `release` reports them again one tick later, once the fields have
 *   reacted to the reset (or at once when nothing is reset).
 */
export interface FormObserver {
  silently: Silently
  hold: () => void
  release: () => void
}

/** Tells every add-on that follows the form (PublicPart.onFormChange); one that throws is logged and the rest still hear it. */
export function notifyFormChange( parts: Array<[ string, PublicPart ]>, form: unknown, values: Record<string, unknown>, ctx: FormChangeContext ): void {
  for ( const [ name, part ] of parts ) {
    if ( 'function' !== typeof part?.onFormChange ) continue

    try {
      part.onFormChange( form, values, { ...ctx } )
    } catch ( err ) {
      console.error( `EpicForms: add-on '${ name }' onFormChange() failed`, err )
    }
  }
}

/**
 * Calls PublicPart.onFormChange on every change of the answers and of the
 * step. Without such an add-on the form's values aren't watched at all. The
 * step the form starts on isn't a change.
 */
export function useFormObserver( form: unknown, methods: FormMethods, parts: Array<[ string, PublicPart ]>, step: number, submissionToken: string, preview = false ): FormObserver {
  const observing = parts.filter( ( [ , part ] ) => 'function' === typeof part?.onFormChange )
  const watching = observing.length > 0

  const current = useRef( { step, submissionToken, preview } )
  current.current = { step, submissionToken, preview }

  /* Core's own changes (the reset after a send) aren't the visitor's: `muted`
     holds back the answers' change while it runs, `unreported` the step it
     moves to, and `held` everything from a send's success until just after
     the reset. */
  const muted = useRef( false )
  const held = useRef( false )
  const releaseTimer = useRef<ReturnType<typeof setTimeout> | null>( null )
  const unreported = useRef<number | null>( null )

  useEffect( () => {
    if ( ! watching ) return
    const subscription = methods.watch( values => {
      if ( muted.current || held.current ) return
      notifyFormChange( observing, form, values, { ...current.current, reason: 'values' } )
    } )
    return () => subscription.unsubscribe()
  }, [ watching ] )

  const previousStep = useRef( step )
  useEffect( () => {
    if ( previousStep.current === step ) return
    previousStep.current = step
    if ( unreported.current === step ) { unreported.current = null; return }
    if ( watching ) notifyFormChange( observing, form, methods.getValues(), { ...current.current, reason: 'step' } )
  }, [ step ] )

  useEffect( () => () => { if ( releaseTimer.current ) clearTimeout( releaseTimer.current ) }, [] )

  const silently = useCallback<Silently>( ( change, toStep ) => {
    muted.current = true
    try {
      change()
    } finally {
      muted.current = false
    }
    // A step that doesn't move raises no change to hold back.
    unreported.current = toStep !== current.current.step ? toStep : null
  }, [] )

  // A release already on its way still lands: being held can't outlast it.
  const hold = useCallback( () => { held.current = true }, [] )

  const release = useCallback( () => {
    if ( releaseTimer.current ) clearTimeout( releaseTimer.current )
    releaseTimer.current = setTimeout( () => {
      releaseTimer.current = null
      held.current = false
    }, 0 )
  }, [] )

  return useMemo( () => ( { silently, hold, release } ), [] )
}
