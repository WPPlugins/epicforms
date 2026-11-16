import { describe, it, expect, vi, afterEach } from 'vitest'
import React, { act } from 'react'
import { createRoot } from 'react-dom/client'
import { useForm } from 'react-hook-form'

import { useFormObserver } from './observe'
import { resetAfterSend } from './resetAfterSend'

;( globalThis as any ).IS_REACT_ACT_ENVIRONMENT = true

const form = { id: 'f1', steps: [] }

let api: any
let watchSpy: ReturnType<typeof vi.fn>

function Harness( { parts, step, token }: { parts: any[], step: number, token: string } ) {
  const methods = useForm( { defaultValues: { a: '' } } )
  watchSpy = vi.spyOn( methods, 'watch' ) as any
  api = methods
  Object.assign( api, useFormObserver( form, methods, parts, step, token ) )
  return null
}

async function mount( parts: any[], step = 0, token = 'tok' ) {
  const root = createRoot( document.createElement( 'div' ) )
  const render = ( props: { step: number } ) => act( async () => root.render( React.createElement( Harness, { parts, token, ...props } ) ) )
  await render( { step } )
  return { root, render }
}

describe( 'useFormObserver', () => {
  afterEach( () => vi.restoreAllMocks() )

  it( 'does not subscribe when no add-on defines onFormChange', async () => {
    const { root } = await mount( [ [ 'x', {} ], [ 'y', { hidden: () => [] } ] ] )
    expect( watchSpy ).not.toHaveBeenCalled()
    act( () => root.unmount() )
  } )

  it( 'reports a value change with the answers and context', async () => {
    const seen = vi.fn()
    const { root } = await mount( [ [ 'x', { onFormChange: seen } ] ], 0, 'tok-1' )
    expect( seen ).not.toHaveBeenCalled()

    await act( async () => { api.setValue( 'a', 'hello' ) } )
    expect( seen ).toHaveBeenCalledTimes( 1 )
    expect( seen ).toHaveBeenCalledWith( form, expect.objectContaining( { a: 'hello' } ), { step: 0, reason: 'values', submissionToken: 'tok-1', preview: false } )
    act( () => root.unmount() )
  } )

  it( 'reports a step change with reason step', async () => {
    const seen = vi.fn()
    const { root, render } = await mount( [ [ 'x', { onFormChange: seen } ] ] )
    expect( seen ).not.toHaveBeenCalled()

    await render( { step: 1 } )
    expect( seen ).toHaveBeenCalledTimes( 1 )
    expect( seen ).toHaveBeenCalledWith( form, { a: '' }, { step: 1, reason: 'step', submissionToken: 'tok', preview: false } )
    act( () => root.unmount() )
  } )

  it( 'tells the add-ons the current step when a value changes later', async () => {
    const seen = vi.fn()
    const { root, render } = await mount( [ [ 'x', { onFormChange: seen } ] ] )
    await render( { step: 1 } )
    seen.mockClear()

    await act( async () => { api.setValue( 'a', 'z' ) } )
    expect( seen.mock.calls[ 0 ][ 2 ] ).toMatchObject( { step: 1, reason: 'values' } )
    act( () => root.unmount() )
  } )

  it( 'a throwing add-on does not stop the next one', async () => {
    const error = vi.spyOn( console, 'error' ).mockImplementation( () => {} )
    const next = vi.fn()
    const { root, render } = await mount( [ [ 'x', { onFormChange: () => { throw new Error( 'boom' ) } } ], [ 'y', { onFormChange: next } ] ] )

    await render( { step: 1 } )
    expect( next ).toHaveBeenCalledTimes( 1 )
    await act( async () => { api.setValue( 'a', 'q' ) } )
    expect( next ).toHaveBeenCalledTimes( 2 )
    expect( error ).toHaveBeenCalled()
    act( () => root.unmount() )
  } )

  it( 'stops following changes once unmounted', async () => {
    const seen = vi.fn()
    const { root } = await mount( [ [ 'x', { onFormChange: seen } ] ] )
    act( () => root.unmount() )
    api.setValue( 'a', 'late' )
    expect( seen ).not.toHaveBeenCalled()
  } )

  it( 'does not report the reset after a send, nor its step change', async () => {
    const seen = vi.fn()
    const { root, render } = await mount( [ [ 'x', { onFormChange: seen } ] ] )
    await render( { step: 2 } )
    await act( async () => { api.setValue( 'a', 'typed' ) } )
    seen.mockClear()

    await act( async () => { resetAfterSend( null, api, { a: '' }, api.silently ) } )
    await render( { step: 0 } )
    expect( api.getValues() ).toEqual( { a: '' } )
    expect( seen ).not.toHaveBeenCalled()

    // ...and the visitor's own changes are reported again afterwards.
    await act( async () => { api.setValue( 'a', 'again' ) } )
    expect( seen ).toHaveBeenCalledTimes( 1 )
    await render( { step: 1 } )
    expect( seen ).toHaveBeenCalledTimes( 2 )
    act( () => root.unmount() )
  } )

  it( 'still reports a later move back to the first step when the reset came from the first step', async () => {
    const seen = vi.fn()
    const { root, render } = await mount( [ [ 'x', { onFormChange: seen } ] ] )
    await act( async () => { resetAfterSend( null, api, { a: '' }, api.silently ) } )
    await render( { step: 1 } )
    await render( { step: 0 } )
    expect( seen.mock.calls.map( c => c[ 2 ].step ) ).toEqual( [ 1, 0 ] )
    act( () => root.unmount() )
  } )
  it( 'holds back the answers\' changes from hold() until a tick after release()', async () => {
    const seen = vi.fn()
    const { root } = await mount( [ [ 'x', { onFormChange: seen } ] ] )

    api.hold()
    await act( async () => { api.setValue( 'a', 'core' ) } )
    api.release()
    await act( async () => { api.setValue( 'a', 'still core' ) } )
    expect( seen ).not.toHaveBeenCalled()

    await act( async () => { await new Promise( r => setTimeout( r, 0 ) ) } )
    await act( async () => { api.setValue( 'a', 'visitor' ) } )
    expect( seen ).toHaveBeenCalledTimes( 1 )
    expect( seen.mock.calls[ 0 ][ 1 ] ).toEqual( { a: 'visitor' } )
    act( () => root.unmount() )
  } )

  it( 'a hold that comes after a release on its way is still released', async () => {
    const seen = vi.fn()
    const { root } = await mount( [ [ 'x', { onFormChange: seen } ] ] )

    api.hold()
    api.release()
    api.hold()
    await act( async () => { await new Promise( r => setTimeout( r, 0 ) ) } )
    await act( async () => { api.setValue( 'a', 'visitor' ) } )
    expect( seen ).toHaveBeenCalledTimes( 1 )
    act( () => root.unmount() )
  } )
} )
