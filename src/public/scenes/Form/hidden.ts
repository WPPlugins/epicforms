import { useEffect, useMemo, useReducer, useRef } from 'react'
import { useWatch, type Control } from 'react-hook-form'
import type { PublicPart } from '../../../common/types/addon'

/** Ids (fields and actions) that add-ons hide for these values. Core never reads rules itself. */
export function hiddenIds( form: unknown, values: Record<string, unknown>, parts: Array<[ string, PublicPart ]> ): Set<string> {
  const out = new Set<string>()

  for ( const [ , part ] of parts ) {
    if ( typeof part?.hidden !== 'function' ) continue

    try {
      // Collected first, so an add-on that throws part-way contributes nothing.
      const ids = Array.from( part.hidden( form, values ), String )
      for ( const id of ids ) out.add( id )
    } catch ( err ) {
      console.error( 'EpicForms: add-on hidden() failed', err )
    }
  }

  return out
}

/** A copy of the submitted values without hidden fields. */
export function stripHidden<T extends Record<string, unknown>>( values: T, hidden: ReadonlySet<string> ): T {
  return Object.fromEntries( Object.entries( values ).filter( ( [ key ] ) => ! hidden.has( key ) ) ) as T
}

const NONE: ReadonlySet<string> = new Set()

const sameSet = ( a: ReadonlySet<string>, b: ReadonlySet<string> ): boolean => a.size === b.size && [ ...a ].every( id => b.has( id ) )

interface FormMethods {
  control: Control<any>
  getValues: ( name?: any ) => any
  unregister: ( name: string, options: { keepDefaultValue: boolean } ) => void
}

/**
 * The ids add-ons hide for the form's current answers (PublicPart.hidden).
 * - A field that becomes hidden, or still holds a value while hidden (after
 *   a reset), is unregistered: its rules don't run and its value is cleared.
 * - When a field shows again, its default (written on mount, which
 *   react-hook-form doesn't broadcast) can change other rules, so the set is
 *   worked out once more.
 * - The same set is returned while its contents don't change.
 * - Without such an add-on the form's values aren't watched at all.
 */
export function useHidden( form: unknown, methods: FormMethods, parts: Array<[ string, PublicPart ]> ): ReadonlySet<string> {
  const watching = parts.length > 0
  const values = useWatch( { control: methods.control, disabled: ! watching } )
  const [ revision, recheck ] = useReducer( ( n: number ) => n + 1, 0 )
  const previous = useRef<ReadonlySet<string>>( NONE )

  const hidden = useMemo( () => {
    if ( ! watching ) return NONE
    const next = hiddenIds( form, methods.getValues() ?? {}, parts )
    return sameSet( next, previous.current ) ? previous.current : next
  }, [ values, revision ] )

  useEffect( () => {
    if ( ! watching ) return
    const before = previous.current
    previous.current = hidden

    for ( const id of hidden ) {
      if ( ! before.has( id ) || undefined !== methods.getValues( id ) ) methods.unregister( id, { keepDefaultValue: true } )
    }

    if ( [ ...before ].some( id => ! hidden.has( id ) ) ) recheck()
  }, [ hidden, values ] )

  return hidden
}
