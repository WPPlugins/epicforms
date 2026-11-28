import type { EditorPart } from '@epicformbuilder/common/types/addon'

/* The Fields tab's outline: the form's fields, step by step, as the canvas shows them. */

export interface OutlineRow {
  id: string
  component: string
  /** The field type, as the palette names it. */
  type: string
  /** What the canvas shows for the field: its label, else what stands in for it. */
  name: string
  /** True when `name` isn't a visible label (a placeholder, a hidden label, the type), so it reads greyed. */
  ghost: boolean
  required: boolean
}

export interface OutlineStep {
  index: number
  title: string
  rows: OutlineRow[]
}

/** Moves field `id` to step `to`, before field `before` there (null: at the end); null where it can't go. */
export type StepMover = ( form: any, id: string, to: number, before: string | null ) => any | null

type Field = Record<string, any>

/* Core's layout blocks and button: never shown as required, whatever they store */
const NO_INPUT = new Set( [ 'Title', 'Subtitle', 'Blank', 'FreeText', 'Submit' ] )

/* "2. Contact details", or "Step 2" for a step still named that way: never "2. Step 2" */
const stepTitle = ( title: unknown, index: number ): string => {
  const own = text( title )
  return ! own || /^step \d+$/i.test( own ) ? `Step ${ index + 1 }` : `${ index + 1 }. ${ own }`
}

/* Labels can be HTML (a consent's link): the outline shows their text. */
const text = ( html: unknown ): string => {
  if ( 'string' !== typeof html || ! html.trim() ) {
    return ''
  }
  const plain = html.includes( '<' ) || html.includes( '&' )
    ? new DOMParser().parseFromString( html, 'text/html' ).body.textContent ?? ''
    : html
  return plain.replace( /\s+/g, ' ' ).trim()
}

export function outlineName ( field: Field, typeLabel: ( component: string ) => string ): { name: string, ghost: boolean } {
  const type = typeLabel( field.component )
  if ( 'Blank' === field.component ) {
    return { name: type, ghost: true }
  }
  const label = text( field.label )
  if ( label && false !== field.showLabel ) {
    return { name: label, ghost: false }
  }
  return { name: text( field.placeholder ) || label || type, ghost: true }
}

/* Top to bottom, then left to right: the canvas's reading order. Fields the layout lacks go last. */
function ordered ( step: { fields: Field[], layout?: Field[] } ): Field[] {
  const place = new Map( ( step.layout ?? [] ).map( item => [ item.i, item ] ) )
  const rank = ( f: Field ) => place.get( f.id )
  return step.fields
    .map( ( f, n ) => ( { f, n } ) )
    .sort( ( a, b ) => {
      const pa = rank( a.f ), pb = rank( b.f )
      if ( ! pa || ! pb ) return ( pa ? 0 : 1 ) - ( pb ? 0 : 1 ) || a.n - b.n
      return pa.y - pb.y || pa.x - pb.x || a.n - b.n
    } )
    .map( ( { f } ) => f )
}

export function outline ( form: any, typeLabel: ( component: string ) => string ): OutlineStep[] {
  return ( form.steps ?? [] ).map( ( step: any, index: number ) => ( {
    index,
    title: stepTitle( step.title, index ),
    rows: ordered( step ).map( field => ( {
      id: field.id,
      component: field.component,
      type: typeLabel( field.component ),
      ...outlineName( field, typeLabel ),
      required: Boolean( field.required ) && ! NO_INPUT.has( field.component ),
    } ) ),
  } ) )
}

/** The move offered by a pinned part on the form (the add-on that splits it into steps), when it has steps. */
export function stepMover ( form: any, getPart: ( component: string ) => Partial<EditorPart> | null | undefined ): StepMover | null {
  if ( ( form.steps?.length ?? 0 ) < 2 ) {
    return null
  }
  for ( const item of form.pinned ?? [] ) {
    const move = getPart( item.component )?.moveFieldToStep
    if ( move ) {
      return move
    }
  }
  return null
}

/**
 * The form a drop would make, and the row the field would then be in on
 * step `to`: the add-on has the last word on where a field lands, so the
 * drop line is drawn from its result. Null where it refuses the move, and
 * within the field's own step (fields are reordered on the canvas).
 */
export function dropPreview ( form: any, move: StepMover, id: string, to: number, before: string | null ): { form: any, index: number } | null {
  const from = ( form.steps ?? [] ).findIndex( ( s: any ) => s.fields.some( ( f: Field ) => f.id === id ) )
  if ( -1 === from || from === to ) {
    return null
  }
  const next = move( form, id, to, before )
  const target = next?.steps?.[ to ]
  if ( ! target ) {
    return null
  }
  const index = ordered( target ).findIndex( f => f.id === id )
  return -1 === index ? null : { form: next, index }
}
