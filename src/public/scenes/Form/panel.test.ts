import { describe, it, expect, vi, afterEach } from 'vitest'
import { act, createElement } from 'react'
import { createRoot } from 'react-dom/client'
import { Provider } from 'react-redux'
import { useFormContext } from 'react-hook-form'

import Form from './index'
import { createStore } from '@epicformbuilder/public/data'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { PluginsContext } from '@epicformbuilder/common/contexts/Plugins'
import { buildFormContext } from './formContext'

;( globalThis as any ).IS_REACT_ACT_ENVIRONMENT = true

const form: any = {
  id: 'f1',
  actions: [],
  pinned: [],
  steps: [ {
    fields: [ { id: 'name', component: 'Text', label: 'Name', showLabel: true, showHint: false, required: false } ],
    layout: [ { i: 'name', x: 0, y: 0, w: 12, h: 1, minH: 1 } ],
  } ],
}

let ctx: any
function Probe() {
  ctx = useFormContext()
  return null
}

const plugins = { getPlugin: () => null, pluginExists: () => false, loadError: () => null }

async function mount( part: Record<string, unknown> = { BelowForm: Probe }, props: Record<string, unknown> = {}, theForm: any = form ) {
  vi.spyOn( PluginsLoader, 'publicParts' ).mockReturnValue( [ [ 'probe', part ] ] as any )
  const el = document.createElement( 'div' )
  document.body.append( el )
  const root = createRoot( el )
  await act( async () => root.render(
    createElement( Provider, { store: createStore() } as any,
      createElement( PluginsContext.Provider, { value: plugins }, createElement( Form, { form: theForm, submissionToken: 't', ...props } ) ) ) ) )
  return { el, root }
}

describe( 'showPanel', () => {
  afterEach( () => { vi.restoreAllMocks(); document.body.innerHTML = '' } )

  it( 'hides the form behind the panel and brings it back with the answers intact', async () => {
    const { el } = await mount()
    const input = el.querySelector( 'input[type=text]' ) as HTMLInputElement
    const formEl = el.querySelector( 'form' ) as HTMLFormElement
    expect( formEl.style.display ).not.toBe( 'none' )

    await act( async () => { ctx.setValue( 'name', 'Ada' ) } )
    expect( input.value ).toBe( 'Ada' )

    await act( async () => { ctx.showPanel( createElement( 'p', { id: 'panel' }, 'x' ) ) } )
    expect( el.querySelector( '#panel' )?.textContent ).toBe( 'x' )
    expect( el.querySelector( 'form' ) ).toBe( formEl )   // still mounted, not re-created
    expect( formEl.style.display ).toBe( 'none' )

    await act( async () => { ctx.showPanel( null ) } )
    expect( el.querySelector( '#panel' ) ).toBeNull()
    expect( formEl.style.display ).not.toBe( 'none' )
    expect( ( el.querySelector( 'input[type=text]' ) as HTMLInputElement ).value ).toBe( 'Ada' )
    expect( ctx.getValues( 'name' ) ).toBe( 'Ada' )
  } )
} )

describe( 'buildFormContext slots', () => {
  it( 'hands the fields BesideSubmit and showPanel', () => {
    const BesideSubmit = () => null
    const showPanel = () => {}
    const context = buildFormContext( {}, () => undefined, 'f', 't', undefined, undefined, undefined, BesideSubmit, showPanel )
    expect( context.BesideSubmit ).toBe( BesideSubmit )
    expect( context.showPanel ).toBe( showPanel )
  } )
} )

describe( 'add-on parts around the public form', () => {
  afterEach( () => { vi.restoreAllMocks(); document.body.innerHTML = '' } )

  const mark = ( id: string ) => ( props: any ) => createElement( 'i', { id, 'data-preview': String( props.preview ) } )

  it( 'places AboveForm before the <form> and BelowForm after it', async () => {
    const { el } = await mount( { AboveForm: mark( 'above' ), BelowForm: mark( 'below' ) } )
    const formEl = el.querySelector( 'form' ) as HTMLFormElement
    const above = el.querySelector( '#above' ) as HTMLElement
    const below = el.querySelector( '#below' ) as HTMLElement

    expect( formEl.contains( above ) || formEl.contains( below ) ).toBe( false )
    expect( above.compareDocumentPosition( formEl ) & Node.DOCUMENT_POSITION_FOLLOWING ).toBeTruthy()
    expect( below.compareDocumentPosition( formEl ) & Node.DOCUMENT_POSITION_PRECEDING ).toBeTruthy()
  } )

  it( 'renders BesideSubmit inside the form, right after core\'s Submit button', async () => {
    const withSubmit = {
      ...form,
      steps: [ {
        fields: [ ...form.steps[ 0 ].fields, { id: 'send', component: 'Submit', label: 'Send' } ],
        layout: [ ...form.steps[ 0 ].layout, { i: 'send', x: 0, y: 1, w: 12, h: 1, minH: 1 } ],
      } ],
    }
    const { el } = await mount( { BesideSubmit: mark( 'beside' ) }, {}, withSubmit )
    const button = el.querySelector( 'input[type=submit]' ) as HTMLInputElement
    const beside = el.querySelector( '#beside' ) as HTMLElement

    expect( el.querySelector( 'form' )?.contains( beside ) ).toBe( true )
    expect( button.nextElementSibling ).toBe( beside )
  } )

  it( 'tells the parts and onFormChange whether the form is an editor preview', async () => {
    const seen = vi.fn()
    const { el } = await mount( { AboveForm: mark( 'above' ), BelowForm: Probe, onFormChange: seen }, { preview: true } )
    expect( el.querySelector( '#above' )?.getAttribute( 'data-preview' ) ).toBe( 'true' )

    await act( async () => { ctx.setValue( 'name', 'Ada' ) } )
    expect( seen.mock.calls[ 0 ][ 2 ] ).toMatchObject( { preview: true } )
  } )

  it( 'says it is not a preview on a live page', async () => {
    const { el } = await mount( { AboveForm: mark( 'above' ) } )
    expect( el.querySelector( '#above' )?.getAttribute( 'data-preview' ) ).toBe( 'false' )
  } )
} )
