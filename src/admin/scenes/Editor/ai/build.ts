// Turns an AI Assistant reply into a form the editor can swap in. The server
// has already checked the reply against the AI catalog (only known
// components and properties, values of the right type, the new-form rules),
// so this adds what only the editor knows: ids, each component's editor
// defaults (core's and add-ons'), the grid layout, email tag mentions, and
// the per-form limits of the editor itself while it applies operations.
//
// Numbers in operations (step_index, field_index, position) refer to the form
// as the model read it, before any operation of the same reply ran.

import uuid4 from 'uuid4'

import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import type { AIOperation, AIOperationContext, AIOperationResult } from '@epicformbuilder/common/types/addon'
import { getDefaults } from '../components/defaults'
import { exclusiveGroup, maxPerForm } from '../data/limits'

export const GRID_COLUMNS = 12

/** What the server says about each catalog component (GET admin/ai). */
export type ComponentRules = Record<string, { kind: string, last: boolean, max?: number, group?: string }>

export interface LayoutItem { i: string, x: number, y: number, w: number, h: number, minH: number }
export interface Field { id: string, component: string, [ key: string ]: unknown }
export interface Step { title: string, description: string, fields: Field[], layout: LayoutItem[], [ key: string ]: unknown }
export interface Form {
  id?: string
  title: string
  description: string
  steps: Step[]
  actions: Field[]
  logic?: unknown[]
  pinned?: Field[]
  tracking?: Record<string, unknown>
  [ key: string ]: unknown
}

export interface Reply {
  type: 'text' | 'form' | 'update'
  message: string
  form?: Record<string, any> | null
  operations?: Array<Record<string, unknown>>
  warnings?: string[]
}

export interface Built {
  /** The form to swap in, or null when nothing changed. */
  form: Form | null
  warnings: string[]
}

const BUILT_INS = [ 'SuccessMessage', 'FailureMessage', 'ProcessingMessage' ]

const isObject = ( v: unknown ): v is Record<string, any> => null !== v && 'object' === typeof v && ! Array.isArray( v )

const clone = <T>( v: T ): T => ( null === v || 'object' !== typeof v ? v : JSON.parse( JSON.stringify( v ) ) )

const isIndex = ( v: unknown, length: number ): v is number => Number.isInteger( v ) && ( v as number ) >= 0 && ( v as number ) < length

const labelOf = ( item: Record<string, unknown> ) => ( 'string' === typeof item.label && item.label ? ` "${ item.label }"` : '' )

const allFields = ( form: Form ): Field[] => form.steps.flatMap( step => step.fields )

// ---------------------------------------------------------------------------
// Components
// ---------------------------------------------------------------------------

function sizeOf( component: string ): { h: number, minH: number } {
  const layout = getDefaults( component ).layout ?? {}
  const h = Number.isInteger( layout.h ) && layout.h > 0 ? layout.h : 27
  const minH = Number.isInteger( layout.minH ) && layout.minH > 0 ? layout.minH : h
  return { h: Math.max( h, minH ), minH }
}

/** Quill mention spans for `{{#tag}}` (what the editor writes, and core's tag service reads). */
export function mentions( html: string ): string {
  return html.replace( /\{\{#([\w-]+)\}\}/g, ( _m, tag: string ) =>
    `<span class="mention" data-id="${ tag }" data-value="${ tag }" data-denotation-char="#">&#xFEFF;<span contenteditable="false">&#xFEFF;<span class="ql-mention-denotation-char">#</span>${ tag }</span>&#xFEFF;</span>`,
  )
}

function uniqueTag( base: string, form: Form ): string {
  const used = new Set( allFields( form ).map( f => f.tag ).filter( Boolean ) )
  if ( ! used.has( base ) ) return base
  let n = 2
  while ( used.has( `${ base }_${ n }` ) ) n++
  return `${ base }_${ n }`
}

/** A new field: its editor defaults, sample hint/placeholder copy cleared, then the AI's properties. */
export function newField( raw: Record<string, any>, form: Form ): Field {
  const { component, ...props } = raw
  const field: Field = { id: uuid4(), component, ...clone( getDefaults( component ).properties ) }

  // The palette's sample copy ("Enter your text here") is wrong for a "Company" field.
  if ( 'string' === typeof field.hint ) field.hint = ''
  if ( 'Text' === component && 'string' === typeof field.placeholder ) field.placeholder = ''

  Object.assign( field, clone( props ) )

  // Pre-selected choices must still be among the new choices.
  if ( Array.isArray( props.options ) && Array.isArray( field.defaults ) ) {
    field.defaults = field.defaults.filter( d => props.options.includes( d ) )
  }

  // An Email field gets a tag so a confirmation email can reply to it.
  if ( 'Email' === component && ! field.tag ) field.tag = uniqueTag( 'email', form )

  return field
}

/** The tag a confirmation email replies to: the AI's "#tag" if an Email field has it, else the first Email field's. */
function replyTag( value: unknown, form: Form, warn: ( m: string ) => void ): string {
  const wanted = String( value ?? '' ).trim().replace( /^#/, '' ).replace( /[^\w-]/g, '' )
  const emails = allFields( form ).filter( f => 'Email' === f.component )
  const tags = emails.map( f => f.tag ).filter( ( t ): t is string => 'string' === typeof t && '' !== t )

  if ( wanted && tags.includes( wanted ) ) return wanted
  if ( tags.length ) return tags[ 0 ]
  if ( emails.length ) {
    emails[ 0 ].tag = uniqueTag( wanted || 'email', form )
    return emails[ 0 ].tag as string
  }

  warn( 'The confirmation email has no Email field to reply to yet; add one before publishing.' )
  return wanted
}

/** Action properties as stored: email mentions, the confirmation email's reply tag. */
function actionProps( component: string, props: Record<string, any>, form: Form, warn: ( m: string ) => void ): Record<string, any> {
  const out = clone( props )
  if ( 'string' === typeof out.body ) out.body = mentions( out.body )
  if ( 'Autoresponder' === component && 'to' in out ) out.to = replyTag( out.to, form, warn )
  return out
}

/** A new action, or why it can't be added. */
function newAction( raw: Record<string, any>, form: Form, warn: ( m: string ) => void ): { action: Field } | { error: string } {
  const { component, ...props } = raw
  // An action the user asked for should run (Redirect's palette default is off).
  const action: Field = { id: uuid4(), component, ...clone( getDefaults( component ).properties ), active: true, ...actionProps( component, props, form, warn ) }

  if ( 'Redirect' === component && ! action.url ) return { error: 'a redirect needs a page address' }
  if ( 'Autoresponder' === component && ! action.to ) action.to = replyTag( 'email', form, warn )
  if ( 'Notification' === component && ! action.to ) warn( 'The notification email has no recipient yet; set one before publishing.' )

  return { action }
}

/**
 * Why one more `component` doesn't fit among `existing`, or null: the
 * editor's own limits (core's and add-ons' maxPerForm / exclusiveGroup) and
 * the AI catalog's.
 */
export function limitError( component: string, existing: Array<{ component: string }>, rules: ComponentRules = {} ): string | null {
  const catalogMax = rules[ component ]?.max ?? 0
  const max = Math.min( maxPerForm( component ), catalogMax > 0 ? catalogMax : Infinity )
  if ( existing.filter( c => c.component === component ).length >= max ) {
    return `the form already has ${ 1 === max ? 'a' : max } ${ component }`
  }
  const groupOf = ( name: string ) => exclusiveGroup( name ) ?? ( rules[ name ]?.group || undefined )
  const group = groupOf( component )
  const other = group ? existing.find( c => c.component !== component && groupOf( c.component ) === group ) : undefined
  return other ? `the form already has ${ other.component }, and only one of them is allowed` : null
}

// ---------------------------------------------------------------------------
// Layout
// ---------------------------------------------------------------------------

const bottomOf = ( layout: LayoutItem[] ) => layout.reduce( ( max, l ) => Math.max( max, l.y + l.h ), 0 )

const rowItem = ( field: Field, y: number ): LayoutItem => ( { i: field.id, x: 0, y, w: GRID_COLUMNS, ...sizeOf( field.component ) } )

/** One full-width row per field, top to bottom. */
export function stack( fields: Field[] ): LayoutItem[] {
  let y = 0
  return fields.map( field => {
    const item = rowItem( field, y )
    y += item.h
    return item
  } )
}

/** Inserts a field at `at` in the list and as a full-width row where the field it displaces was. */
function insertField( step: Step, field: Field, at: number ): void {
  const target = at < step.fields.length ? step.layout.find( l => l.i === step.fields[ at ].id ) : undefined
  const item = rowItem( field, target ? target.y : bottomOf( step.layout ) )
  if ( target ) {
    for ( const l of step.layout ) if ( l.y >= item.y ) l.y += item.h
  }
  step.fields.splice( at, 0, field )
  step.layout.push( item )
}

/** Removes a field and, as the editor's Delete does, closes the gap unless its row has other fields. */
function removeAt( step: Step, at: number ): Field {
  const [ removed ] = step.fields.splice( at, 1 )
  const item = step.layout.find( l => l.i === removed.id )
  step.layout = step.layout.filter( l => l.i !== removed.id )
  if ( item && ! step.layout.some( l => l.y === item.y ) ) {
    for ( const l of step.layout ) if ( l.y > item.y ) l.y -= item.h
  }
  return removed
}

/** Moves every `last` component (Submit, payment fields) of an earlier step to the bottom of the last step. */
export function keepLastOnLastStep( form: Form, rules: ComponentRules ): void {
  const last = form.steps.length - 1
  for ( let s = 0; s < last; s++ ) {
    for ( const field of form.steps[ s ].fields.filter( f => rules[ f.component ]?.last ) ) {
      removeAt( form.steps[ s ], form.steps[ s ].fields.indexOf( field ) )
      const target = form.steps[ last ]
      target.fields.push( field )
      target.layout.push( rowItem( field, bottomOf( target.layout ) ) )
    }
  }
}

// ---------------------------------------------------------------------------
// New forms
// ---------------------------------------------------------------------------

/** The three built-in messages every form has, with the editor's defaults. */
export function builtInActions(): Field[] {
  return BUILT_INS.map( component => ( { id: uuid4(), component, ...clone( getDefaults( component ).properties ) } ) )
}

/** A complete editor form from the server's checked `form`. */
export function buildForm( raw: Record<string, any>, warn: ( m: string ) => void ): Form {
  const form: Form = {
    title: 'string' === typeof raw.title && raw.title ? raw.title : 'Untitled Form',
    description: 'string' === typeof raw.description ? raw.description : '',
    steps: [],
    actions: builtInActions(),
    logic: [],
    pinned: [],
  }

  for ( const rawStep of Array.isArray( raw.steps ) ? raw.steps : [] ) {
    const step: Step = { title: String( rawStep?.title ?? '' ), description: String( rawStep?.description ?? '' ), fields: [], layout: [] }
    form.steps.push( step )
    for ( const rawField of Array.isArray( rawStep?.fields ) ? rawStep.fields : [] ) {
      if ( isObject( rawField ) && 'string' === typeof rawField.component ) step.fields.push( newField( rawField, form ) )
    }
    step.layout = stack( step.fields )
  }

  for ( const rawAction of Array.isArray( raw.actions ) ? raw.actions : [] ) {
    if ( ! isObject( rawAction ) || 'string' !== typeof rawAction.component ) continue
    const { component, ...props } = rawAction
    const builtIn = form.actions.find( a => a.component === component && BUILT_INS.includes( component ) )
    if ( builtIn ) {
      Object.assign( builtIn, clone( props ) )
      continue
    }
    const built = newAction( rawAction, form, warn )
    if ( 'error' in built ) warn( `${ component } was left out: ${ built.error }.` )
    else form.actions.push( built.action )
  }

  for ( const rawPinned of Array.isArray( raw.pinned ) ? raw.pinned : [] ) {
    if ( ! isObject( rawPinned ) || 'string' !== typeof rawPinned.component ) continue
    const { component, ...props } = rawPinned
    form.pinned!.push( { id: uuid4(), component, ...clone( getDefaults( component ).properties ), ...clone( props ) } )
  }

  if ( isObject( raw.tracking ) ) form.tracking = clone( raw.tracking )

  return form
}

// ---------------------------------------------------------------------------
// Operations
// ---------------------------------------------------------------------------

/** Core's own operations. Each gets a working copy it may change in place. */
type CoreOperation = ( form: Form, op: Record<string, any>, ctx: AIOperationContext, rules: ComponentRules ) => string | { error: string }

/** The field an operation names: { step, index } now, or why not. */
function fieldAt( op: Record<string, any>, ctx: AIOperationContext ): { step: number, index: number } | { error: string } {
  const id = ctx.fieldId( op.step_index ?? 0, op.field_index )
  if ( ! id ) return { error: `there is no field ${ String( op.field_index ) } on step ${ String( op.step_index ?? 0 ) }` }
  return ctx.locate( id ) ?? { error: `field ${ String( op.field_index ) } was already removed` }
}

function actionAt( form: Form, op: Record<string, any>, ctx: AIOperationContext ): number | { error: string } {
  const id = ctx.actionId( op.field_index )
  if ( ! id ) return { error: `there is no action ${ String( op.field_index ) }` }
  const at = form.actions.findIndex( a => a.id === id )
  return -1 === at ? { error: `action ${ String( op.field_index ) } was already removed` } : at
}

/** The editor's Show label / Show hint switches are on while any field has them on; a new field follows them. */
function followSwitches( form: Form, field: Field ): void {
  const others = allFields( form ).filter( f => 'Submit' !== f.component )
  for ( const key of [ 'showLabel', 'showHint' ] ) {
    if ( 'boolean' !== typeof field[ key ] ) continue
    const withKey = others.filter( f => 'boolean' === typeof f[ key ] )
    if ( withKey.length ) field[ key ] = withKey.some( f => f[ key ] )
  }
}

const evenWidths = ( count: number ) =>
  Array.from( { length: count }, ( _, i ) => Math.floor( GRID_COLUMNS / count ) + ( i < GRID_COLUMNS % count ? 1 : 0 ) )

const CORE_OPERATIONS: Record<string, CoreOperation> = {
  add_field: ( form, op, ctx, rules ) => {
    const raw = op.field
    if ( ! isObject( raw ) ) return { error: 'no field was given' }
    const limit = limitError( raw.component, allFields( form ), rules )
    if ( limit ) return { error: limit }

    const last = rules[ raw.component ]?.last
    const s = last ? form.steps.length - 1 : ctx.step( op.step_index ?? 0 )
    if ( null === s ) return { error: `there is no step ${ String( op.step_index ) }` }
    const step = form.steps[ s ]

    const field = newField( raw, form )
    followSwitches( form, field )

    let at: number | null = null
    if ( undefined !== op.position && ! last ) {
      const before = ctx.fieldId( op.step_index ?? 0, op.position )
      const where = before ? ctx.locate( before ) : null
      if ( where && where.step === s ) at = where.index
    }
    if ( null === at ) {
      // Before the Submit button (a field also before payment fields): Submit closes the form.
      const end = step.fields.findIndex( f => last ? 'Submit' === f.component : rules[ f.component ]?.last )
      at = -1 === end ? step.fields.length : end
    }

    insertField( step, field, at )
    return `added ${ field.component }${ labelOf( field ) }`
  },

  update_field: ( form, op, ctx ) => {
    const where = fieldAt( op, ctx )
    if ( 'error' in where ) return where
    const field = form.steps[ where.step ].fields[ where.index ]
    if ( ! isObject( op.properties ) ) return { error: 'no properties were given' }
    Object.assign( field, clone( op.properties ) )
    if ( Array.isArray( op.properties.options ) && Array.isArray( field.defaults ) ) {
      field.defaults = field.defaults.filter( d => op.properties.options.includes( d ) )
    }
    return `updated ${ field.component }${ labelOf( field ) }`
  },

  remove_field: ( form, op, ctx ) => {
    const where = fieldAt( op, ctx )
    if ( 'error' in where ) return where
    const removed = removeAt( form.steps[ where.step ], where.index )
    // As the editor's Delete: the field's own conditions go with it.
    if ( Array.isArray( form.logic ) ) form.logic = form.logic.filter( entry => ( entry as any )?.target !== removed.id )
    return `removed ${ removed.component }${ labelOf( removed ) }`
  },

  update_layout: ( form, op, ctx ) => {
    const s = ctx.step( op.step_index ?? 0 )
    if ( null === s ) return { error: `there is no step ${ String( op.step_index ) }` }
    const step = form.steps[ s ]
    if ( ! Array.isArray( op.rows ) || ! op.rows.length ) return { error: 'no rows were given' }

    const placed = new Set<string>()
    const rows: Array<{ ids: string[], widths?: number[] }> = []
    for ( const row of op.rows ) {
      const ids = ( Array.isArray( row?.fields ) ? row.fields : [] )
        .map( ( n: unknown ) => ctx.fieldId( op.step_index ?? 0, n ) )
        .filter( ( id: string | null ): id is string => !! id && step.fields.some( f => f.id === id ) && ! placed.has( id ) )
      if ( ! ids.length ) continue
      if ( ids.length > GRID_COLUMNS ) return { error: `a row can hold at most ${ GRID_COLUMNS } fields` }
      ids.forEach( ( id: string ) => placed.add( id ) )
      rows.push( { ids, widths: Array.isArray( row.widths ) ? row.widths : undefined } )
    }
    if ( ! rows.length ) return { error: 'no field of the step was placed' }

    // Fields the rows forgot keep their order, each on its own row at the end.
    const missing = step.fields.filter( f => ! placed.has( f.id ) )
    if ( missing.length ) {
      ctx.warn( `Some fields weren't placed in the new layout, so they were put on their own rows at the end.` )
      missing.forEach( f => rows.push( { ids: [ f.id ] } ) )
    }

    let y = 0
    for ( const { ids, widths } of rows ) {
      const valid = widths && widths.length === ids.length && widths.every( w => Number.isInteger( w ) && w >= 1 )
        && widths.reduce( ( a, w ) => a + w, 0 ) === GRID_COLUMNS
      const columns = valid ? widths! : evenWidths( ids.length )
      const items = ids.map( id => {
        let item = step.layout.find( l => l.i === id )
        if ( ! item ) {
          item = rowItem( step.fields.find( f => f.id === id )!, 0 )
          step.layout.push( item )
        }
        return item
      } )
      const height = Math.max( ...items.map( item => item.h ) )
      let x = 0
      items.forEach( ( item, i ) => {
        Object.assign( item, { x, y, w: columns[ i ], h: height } )
        x += columns[ i ]
      } )
      y += height
    }
    return `arranged ${ step.fields.length } fields in ${ rows.length } rows`
  },

  update_form_title: ( form, op ) => {
    const changed: string[] = []
    if ( 'string' === typeof op.title && op.title.trim() ) {
      form.title = op.title
      changed.push( 'title' )
    }
    if ( 'string' === typeof op.description ) {
      form.description = op.description
      changed.push( 'description' )
    }
    return changed.length ? `changed the form ${ changed.join( ' and ' ) }` : { error: 'no title or description was given' }
  },

  add_action: ( form, op, ctx, rules ) => {
    if ( ! isObject( op.field ) ) return { error: 'no action was given' }
    const limit = limitError( op.field.component, form.actions, rules )
    if ( limit ) return { error: limit }
    const built = newAction( op.field, form, ctx.warn )
    if ( 'error' in built ) return built
    form.actions.push( built.action )
    return `added ${ built.action.component }${ labelOf( built.action ) }`
  },

  update_action: ( form, op, ctx ) => {
    const at = actionAt( form, op, ctx )
    if ( 'number' !== typeof at ) return at
    if ( ! isObject( op.properties ) ) return { error: 'no properties were given' }
    const item = form.actions[ at ]
    Object.assign( item, actionProps( item.component, op.properties, form, ctx.warn ) )
    return `updated ${ item.component }${ labelOf( item ) }`
  },

  remove_action: ( form, op, ctx ) => {
    const at = actionAt( form, op, ctx )
    if ( 'number' !== typeof at ) return at
    const item = form.actions[ at ]
    if ( BUILT_INS.includes( item.component ) ) return { error: `the built-in ${ item.component } can't be removed` }
    form.actions.splice( at, 1 )
    if ( Array.isArray( form.logic ) ) form.logic = form.logic.filter( entry => ( entry as any )?.target !== item.id )
    return `removed ${ item.component }${ labelOf( item ) }`
  },

  update_tracking: ( form, op ) => {
    const tracking = { dataLayer: true, gtag: true, metaPixel: true, event: '', ...( isObject( form.tracking ) ? form.tracking : {} ) }
    for ( const key of [ 'dataLayer', 'gtag', 'metaPixel' ] ) {
      if ( 'boolean' === typeof op[ key ] ) tracking[ key as 'gtag' ] = op[ key ]
    }
    if ( 'string' === typeof op.event ) tracking.event = /^[A-Za-z0-9_-]{1,40}$/.test( op.event ) ? op.event : ''
    form.tracking = tracking
    return 'changed conversion tracking'
  },
}

/** Operations add-ons registered (the `aiOperations` admin slot). */
function addonOperations(): Record<string, AIOperation> {
  const out: Record<string, AIOperation> = {}
  for ( const part of PluginsLoader.adminParts() ) {
    for ( const op of part.aiOperations ?? [] ) {
      if ( op && 'string' === typeof op.name && 'function' === typeof op.apply && ! ( op.name in CORE_OPERATIONS ) && ! out[ op.name ] ) out[ op.name ] = op
    }
  }
  return out
}

const STEP_KEY = '__aiStep'

/**
 * Applies operations in order to a copy of `start`. Each one applies fully or
 * is skipped with a reason; one bad operation never stops the rest.
 */
export function applyOperations( start: Form, operations: Array<Record<string, unknown>>, rules: ComponentRules ): { form: Form, applied: string[], warnings: string[] } {
  start = { ...start, steps: Array.isArray( start.steps ) ? start.steps : [], actions: Array.isArray( start.actions ) ? start.actions : [] }
  let form: Form = clone( start )
  form.steps = form.steps.map( ( step, n ) => ( { ...step, [ STEP_KEY ]: n } ) )

  // Every number refers to the form as the model read it.
  const seenFields = start.steps.map( step => step.fields.map( f => f.id ) )
  const seenActions = start.actions.map( a => a.id )
  const warnings: string[] = []
  const applied: string[] = []
  let nextStep = seenFields.length

  const ctx: AIOperationContext = {
    step: index => {
      if ( ! Number.isInteger( index ) || ( index as number ) < 0 || ( index as number ) >= nextStep ) return null
      const now = form.steps.findIndex( step => step[ STEP_KEY ] === index )
      return -1 === now ? null : now
    },
    newStep: step => ( { ...step, [ STEP_KEY ]: nextStep++ } ),
    fieldId: ( step, index ) => isIndex( step, seenFields.length ) && isIndex( index, seenFields[ step ].length ) ? seenFields[ step ][ index ] : null,
    actionId: index => isIndex( index, seenActions.length ) ? seenActions[ index ] : null,
    locate: id => {
      for ( const [ s, step ] of form.steps.entries() ) {
        const index = step.fields.findIndex( f => f.id === id )
        if ( -1 !== index ) return { step: s, index }
      }
      return null
    },
    warn: message => { warnings.push( message ) },
  }

  const addons = addonOperations()

  operations.forEach( ( op, n ) => {
    const name = String( op.action ?? '' )
    let result: string | { error: string }

    if ( CORE_OPERATIONS[ name ] ) {
      result = CORE_OPERATIONS[ name ]( form, op as Record<string, any>, ctx, rules )
    } else if ( addons[ name ] ) {
      let out: AIOperationResult
      try {
        out = addons[ name ].apply( clone( form ), op, ctx )
      } catch ( error ) {
        console.error( `Epic Forms: the AI operation "${ name }" failed`, error )
        out = { error: 'it failed' }
      }
      if ( 'form' in out && isObject( out.form ) && Array.isArray( out.form.steps ) ) {
        form = out.form
        result = out.done
      } else {
        result = { error: 'error' in out ? out.error : 'it failed' }
      }
    } else {
      result = { error: 'the editor can’t apply it' }
    }

    if ( 'string' === typeof result ) applied.push( result )
    else warnings.push( `Change ${ n + 1 } (${ name }) was left out: ${ result.error }.` )
  } )

  keepLastOnLastStep( form, rules )
  form.steps = form.steps.map( ( { [ STEP_KEY ]: _key, ...step } ) => step as Step )

  return { form, applied, warnings }
}

/** The reply as a form to swap in (or null), plus everything the user should hear about. */
export function applyReply( current: Form, reply: Reply, rules: ComponentRules ): Built {
  const warnings = [ ...( reply.warnings ?? [] ) ]
  const warn = ( m: string ) => { warnings.push( m ) }

  if ( 'form' === reply.type && isObject( reply.form ) ) {
    let form = buildForm( reply.form, warn )
    if ( reply.operations?.length ) {
      const result = applyOperations( form, reply.operations, rules )
      form = result.form
      warnings.push( ...result.warnings )
    }
    return { form, warnings }
  }

  if ( 'update' === reply.type && reply.operations?.length ) {
    const result = applyOperations( current, reply.operations, rules )
    warnings.push( ...result.warnings )
    return { form: result.applied.length ? result.form : null, warnings }
  }

  return { form: null, warnings }
}
