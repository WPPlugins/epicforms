import type { ComponentType } from 'react'

export interface Slot {
  key: string
  item: Record<string, any>
  Component: ComponentType<any>
}

/** Steps the visitor walks through; a form always has at least one. */
export const stepCount = ( form: { steps?: unknown[] } ): number => Math.max( 1, form.steps?.length ?? 0 )

/** Only the last step may submit (Enter in an earlier step's input must not). */
export const isLastStep = ( step: number, count: number ): boolean => step >= count - 1

/** The registered Header/Footer of each pinned component; one whose add-on is gone renders nothing. */
export function pinnedParts(
  form: { pinned?: Array<Record<string, any>> },
  getPlugin: ( name: string ) => unknown,
): { headers: Slot[], footers: Slot[] } {
  const headers: Slot[] = []
  const footers: Slot[] = []

  for ( const item of form.pinned ?? [] ) {
    const part = getPlugin( item.component ) as { Header?: ComponentType<any>, Footer?: ComponentType<any> } | null
    if ( part?.Header ) headers.push( { key: item.id, item, Component: part.Header } )
    if ( part?.Footer ) footers.push( { key: item.id, item, Component: part.Footer } )
  }

  return { headers, footers }
}

/** Where the first failing field sits, in step order: a submit can fail on a hidden step. */
export function firstErrorLocation(
  form: { steps?: Array<{ fields: Array<{ id: string }> }> },
  errors: Record<string, unknown>,
): { step: number, id: string } | null {
  for ( const [ step, { fields } ] of ( form.steps ?? [] ).entries() ) {
    const field = fields.find( f => f.id in errors )
    if ( field ) return { step, id: field.id }
  }

  return null
}
