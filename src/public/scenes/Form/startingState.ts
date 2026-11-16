import type { PublicPart, StartingState } from '../../../common/types/addon'
import { stepCount } from './steps'

/** How long core waits for one add-on's startingState() before treating it as null. */
export const STARTING_STATE_TIMEOUT_MS = 5000

const isObject = ( value: unknown ): value is Record<string, unknown> => 'object' === typeof value && null !== value && ! Array.isArray( value )

const isScalar = ( value: unknown ): boolean => 'string' === typeof value || 'boolean' === typeof value || ( 'number' === typeof value && Number.isFinite( value ) )

/**
 * Whether an add-on's answer has the shape of the field's default: a list
 * for a list (Checkbox, File), an object for an add-on field whose default is
 * one, otherwise a string, number or boolean (dates and times as the ISO
 * strings a submission sends).
 */
const fits = ( value: unknown, fallback: unknown ): boolean => {
  if ( Array.isArray( fallback ) ) return Array.isArray( value )
  if ( isObject( fallback ) ) return isObject( value )
  return isScalar( value )
}

const fieldIds = ( form: { steps?: Array<{ fields?: Array<{ id: string }> }> } ): Set<string> =>
  new Set( ( form.steps ?? [] ).flatMap( s => ( s.fields ?? [] ).map( f => f.id ) ) )

/**
 * The form's starting answers and step: the defaults with every add-on's
 * `values` laid over them (later add-ons win), for field ids the form has and
 * answers shaped like the field's default (see `fits`). A step outside the
 * form is ignored.
 */
export function mergeStartingState(
  defaults: Record<string, unknown>,
  form: { steps?: Array<{ fields?: Array<{ id: string }> }> },
  states: Array<StartingState | null | undefined>,
): { values: Record<string, unknown>, step: number } {
  const ids = fieldIds( form )
  const count = stepCount( form )
  const values = { ...defaults }
  let step = 0

  for ( const state of states ) {
    if ( ! state ) continue

    if ( isObject( state.values ) ) {
      for ( const [ id, value ] of Object.entries( state.values ) ) {
        if ( ids.has( id ) && fits( value, defaults[ id ] ) ) values[ id ] = value
      }
    }

    if ( 'number' === typeof state.step && Number.isInteger( state.step ) && state.step >= 0 && state.step < count ) step = state.step
  }

  return { values, step }
}

/**
 * Awaits every add-on's `startingState( form, { preview } )`, each bounded by
 * `timeoutMs`. A throw, a rejection, a timeout (logged as a warning) or a
 * result that isn't an object counts as null. Only add-ons that define it are
 * asked; results keep the add-ons' order.
 */
export async function resolveStartingStates(
  parts: Array<[ string, PublicPart ]>,
  form: unknown,
  timeoutMs: number = STARTING_STATE_TIMEOUT_MS,
  { preview = false }: { preview?: boolean } = {},
): Promise<Array<StartingState | null>> {
  const asking = parts.filter( ( [ , part ] ) => 'function' === typeof part?.startingState )

  return Promise.all( asking.map( async ( [ name, part ] ) => {
    let timer: ReturnType<typeof setTimeout> | undefined

    try {
      const timeout = new Promise<null>( resolve => {
        timer = setTimeout( () => {
          console.warn( `EpicForms: add-on '${ name }' startingState() took longer than ${ timeoutMs } ms and was ignored` )
          resolve( null )
        }, timeoutMs )
      } )
      const result = await Promise.race( [ Promise.resolve().then( () => part.startingState!( form, { preview } ) ), timeout ] )
      return isObject( result ) ? result as StartingState : null
    } catch ( err ) {
      console.error( `EpicForms: add-on '${ name }' startingState() failed`, err )
      return null
    } finally {
      clearTimeout( timer )
    }
  } ) )
}
