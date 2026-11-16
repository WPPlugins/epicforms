import { describe, it, expect, vi } from 'vitest'
import { resetAfterSend } from './resetAfterSend'

describe( 'resetAfterSend', () => {
  it( 'runs the browser\'s own form reset before react-hook-form\'s, so uncontrolled inputs are cleared', () => {
    const element = document.createElement( 'form' )
    const honeypot = document.createElement( 'input' )
    element.append( honeypot )
    honeypot.value = 'spam'

    const order: string[] = []
    vi.spyOn( element, 'reset' ).mockImplementation( () => { order.push( 'native' ); HTMLFormElement.prototype.reset.call( element ) } )
    const methods = { reset: vi.fn( () => { order.push( 'rhf' ) } ) }

    resetAfterSend( element, methods, { a: '' }, ( change ) => change() )

    expect( honeypot.value ).toBe( '' )
    expect( order ).toEqual( [ 'native', 'rhf' ] )
    expect( methods.reset ).toHaveBeenCalledWith( { a: '' }, { keepIsSubmitSuccessful: true } )
  } )

  it( 'resets without a form element', () => {
    const methods = { reset: vi.fn() }
    resetAfterSend( null, methods, { a: '' }, ( change ) => change() )
    expect( methods.reset ).toHaveBeenCalledTimes( 1 )
  } )

  it( 'moves to the first step silently', () => {
    const silently = vi.fn( ( change: () => void ) => change() )
    resetAfterSend( null, { reset: () => {} }, {}, silently )
    expect( silently ).toHaveBeenCalledWith( expect.any( Function ), 0 )
  } )
} )
