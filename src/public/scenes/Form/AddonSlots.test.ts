import { describe, it, expect, vi, afterEach } from 'vitest'
import { act, createElement } from 'react'
import { createRoot } from 'react-dom/client'

import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { AboveForm, BelowForm, BesideSubmit } from './AddonSlots'

;( globalThis as any ).IS_REACT_ACT_ENVIRONMENT = true

const form = { id: 'f1' }
const text = ( value: string ) => () => createElement( 'i', null, value )

async function mount( node: any ) {
  const el = document.createElement( 'div' )
  const root = createRoot( el )
  await act( async () => root.render( node ) )
  return { el, root }
}

const parts = ( list: any[] ) => vi.spyOn( PluginsLoader, 'publicParts' ).mockReturnValue( list as any )

describe( 'public add-on slots', () => {
  afterEach( () => vi.restoreAllMocks() )

  it( 'render nothing when no add-on defines the slot', async () => {
    parts( [ [ 'a', {} ], [ 'b', { hidden: () => [] } ] ] )
    for ( const Slot of [ AboveForm, BelowForm, BesideSubmit ] ) {
      const { el } = await mount( createElement( Slot, { form } ) )
      expect( el.innerHTML ).toBe( '' )
    }
  } )

  it( 'render every add-on\'s part, in order, for its own slot', async () => {
    parts( [
      [ 'a', { AboveForm: text( 'a-above' ), BesideSubmit: text( 'a-beside' ) } ],
      [ 'b', { BelowForm: text( 'b-below' ), AboveForm: text( 'b-above' ) } ],
    ] )
    expect( ( await mount( createElement( AboveForm, { form } ) ) ).el.textContent ).toBe( 'a-aboveb-above' )
    expect( ( await mount( createElement( BelowForm, { form } ) ) ).el.textContent ).toBe( 'b-below' )
    expect( ( await mount( createElement( BesideSubmit, { form } ) ) ).el.textContent ).toBe( 'a-beside' )
  } )

  it( 'hand each part the form and whether it is a preview', async () => {
    const seen = vi.fn()
    parts( [ [ 'a', { BelowForm: ( props: any ) => { seen( props ); return null } } ] ] )
    await mount( createElement( BelowForm, { form } ) )
    expect( seen ).toHaveBeenCalledWith( { form, preview: false } )
    await mount( createElement( BelowForm, { form, preview: true } ) )
    expect( seen ).toHaveBeenLastCalledWith( { form, preview: true } )
  } )

  it( 'keep rendering the other parts when one add-on crashes', async () => {
    vi.spyOn( console, 'error' ).mockImplementation( () => {} )
    parts( [
      [ 'bad', { AboveForm: () => { throw new Error( 'boom' ) } } ],
      [ 'good', { AboveForm: text( 'fine' ) } ],
    ] )
    const { el } = await mount( createElement( AboveForm, { form } ) )
    expect( el.textContent ).toBe( 'fine' )
  } )
} )
