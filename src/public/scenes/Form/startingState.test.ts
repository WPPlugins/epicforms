import { describe, it, expect, vi, afterEach } from 'vitest'
import { mergeStartingState, resolveStartingStates } from './startingState'

const form = { steps: [ { fields: [ { id: 'a' }, { id: 'b' } ] }, { fields: [ { id: 'c' } ] } ] }
const defaults = { a: '', b: '', c: '' }

describe( 'mergeStartingState', () => {
  it( 'keeps the defaults when nothing is given', () => {
    expect( mergeStartingState( defaults, form, [] ) ).toEqual( { values: defaults, step: 0 } )
    expect( mergeStartingState( defaults, form, [ null ] ) ).toEqual( { values: defaults, step: 0 } )
  } )

  it( 'ignores ids that are not fields of the form', () => {
    const { values } = mergeStartingState( defaults, form, [ { values: { a: 'x', zzz: 'y', __proto__: 'p' } } ] )
    expect( values ).toEqual( { a: 'x', b: '', c: '' } )
  } )

  it( 'lets later states win', () => {
    const { values, step } = mergeStartingState( defaults, form, [ { values: { a: '1', b: '2' }, step: 1 }, null, { values: { a: '3' } } ] )
    expect( values ).toEqual( { a: '3', b: '2', c: '' } )
    expect( step ).toBe( 1 )
  } )

  it( 'does not change the defaults it was given', () => {
    mergeStartingState( defaults, form, [ { values: { a: 'x' } } ] )
    expect( defaults.a ).toBe( '' )
  } )

  it.each( [ [ -1 ], [ 2 ], [ 1.5 ], [ NaN ], [ '1' ] ] )( 'treats the step %s as the first step', ( step ) => {
    expect( mergeStartingState( defaults, form, [ { step: step as any } ] ).step ).toBe( 0 )
  } )

  it( 'takes only answers shaped like the field\'s default', () => {
    const shaped = { steps: [ { fields: [ { id: 'text' }, { id: 'pick' }, { id: 'date' }, { id: 'files' }, { id: 'pay' }, { id: 'num' }, { id: 'on' } ] } ] }
    const base = { text: '', pick: [ 'A' ], date: null, files: [], pay: { amount: 0 }, num: '', on: '' }

    const wrong = mergeStartingState( base, shaped, [ { values: {
      text: { x: 1 }, pick: null, date: [ 'x' ], files: 'cv.pdf', pay: [ 1 ], num: undefined, on: () => {},
    } as any } ] ).values
    expect( wrong ).toEqual( base )

    const right = mergeStartingState( base, shaped, [ { values: {
      text: 'Ada', pick: [ 'B' ], date: '2026-11-14', files: [ { id: 'u1' } ], pay: { amount: 5 }, num: 3, on: true,
    } } ] ).values
    expect( right ).toEqual( { text: 'Ada', pick: [ 'B' ], date: '2026-11-14', files: [ { id: 'u1' } ], pay: { amount: 5 }, num: 3, on: true } )
  } )

  it( 'starts at a step inside the form', () => {
    expect( mergeStartingState( defaults, form, [ { step: 1 } ] ).step ).toBe( 1 )
  } )
} )

describe( 'resolveStartingStates', () => {
  afterEach( () => { vi.useRealTimers(); vi.restoreAllMocks() } )

  const part = ( startingState?: unknown ): [ string, any ] => [ 'x', { startingState } ]

  it( 'awaits every add-on that defines startingState, in order', async () => {
    const seen = vi.fn()
    const out = await resolveStartingStates( [
      part(),
      part( ( f: unknown ) => { seen( f ); return { values: { a: '1' } } } ),
      part( async () => ( { step: 1 } ) ),
    ], form, 5000 )
    expect( out ).toEqual( [ { values: { a: '1' } }, { step: 1 } ] )
    expect( seen ).toHaveBeenCalledWith( form )
  } )

  it( 'tells each add-on whether the form is a preview', async () => {
    const seen = vi.fn( () => null )
    await resolveStartingStates( [ part( seen ) ], form, 5000 )
    await resolveStartingStates( [ part( seen ) ], form, 5000, { preview: true } )
    expect( seen.mock.calls ).toEqual( [ [ form, { preview: false } ], [ form, { preview: true } ] ] )
  } )

  it( 'counts a throw and a rejection as null', async () => {
    vi.spyOn( console, 'error' ).mockImplementation( () => {} )
    const out = await resolveStartingStates( [
      part( () => { throw new Error( 'x' ) } ),
      part( () => Promise.reject( new Error( 'y' ) ) ),
      part( () => ( { step: 1 } ) ),
    ], form, 5000 )
    expect( out ).toEqual( [ null, null, { step: 1 } ] )
  } )

  it( 'counts an add-on that takes too long as null, and says so', async () => {
    vi.useFakeTimers()
    vi.spyOn( console, 'error' ).mockImplementation( () => {} )
    const warn = vi.spyOn( console, 'warn' ).mockImplementation( () => {} )
    const pending = resolveStartingStates( [ [ 'slow', { startingState: () => new Promise( () => {} ) } ], part( () => ( { step: 1 } ) ) ], form, 5000 )
    await vi.advanceTimersByTimeAsync( 4999 )
    let done = false
    pending.then( () => { done = true } )
    await vi.advanceTimersByTimeAsync( 0 )
    expect( done ).toBe( false )
    await vi.advanceTimersByTimeAsync( 1 )
    expect( await pending ).toEqual( [ null, { step: 1 } ] )
    expect( warn ).toHaveBeenCalledTimes( 1 )
    expect( warn ).toHaveBeenCalledWith( "EpicForms: add-on 'slow' startingState() took longer than 5000 ms and was ignored" )
  } )

  it( 'drops a result that is not an object', async () => {
    const out = await resolveStartingStates( [ part( () => 'nope' ), part( () => [ 1 ] ) ], form, 5000 )
    expect( out ).toEqual( [ null, null ] )
  } )

  it( 'resolves to nothing when no add-on defines it', async () => {
    expect( await resolveStartingStates( [ part() ], form, 5000 ) ).toEqual( [] )
  } )
} )
