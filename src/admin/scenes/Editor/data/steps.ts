import type { EditorPart } from '@epicformbuilder/common/types/addon'

import { addComponent, addPinned } from '../../../data/form/actions'

/** The step index the canvas can show: a replaced form may have fewer steps than before. */
export const clampStep = ( step: number, count: number ): number =>
  Math.min( Math.max( 0, step ), Math.max( 0, count - 1 ) )

/** A palette click: a pinned part goes to the form-level list, anything else to the current step. */
export function addComponentAction(
  step: number,
  id: string,
  component: string,
  part: EditorPart | null,
  defaults: { properties: Record<string, unknown>, layout?: Record<string, unknown> },
  afterId: string | null = null,
) {
  return part?.pinned
    ? addPinned( id, component, defaults.properties )
    : addComponent( step, id, component, defaults.properties, defaults.layout, afterId )
}
