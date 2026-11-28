/** One field's place on the canvas grid (react-grid-layout units). */
export interface LayoutItem {
  i: string
  x: number
  y: number
  w: number
  h: number
  minH?: number
}

interface FieldRef {
  id: string
  component: string
}

const bottom = ( layout: LayoutItem[] ): number =>
  layout.reduce( ( max, l ) => Math.max( max, l.y + l.h ), 0 )

/**
 * Where a field added from the list goes, as a grid row: below the row of the
 * selected field (a full row of its own, never into a free half), else above
 * the step's Submit button, else at the bottom of the step.
 */
export function insertionY ( layout: LayoutItem[], fields: FieldRef[], afterId: string | null ): number {
  const selected = afterId ? layout.find( l => l.i === afterId ) : undefined
  if ( selected ) {
    const top = selected.y
    const end = selected.y + selected.h
    // Every item sharing rows with the selected one belongs to its row.
    return layout
      .filter( l => l.y < end && l.y + l.h > top )
      .reduce( ( max, l ) => Math.max( max, l.y + l.h ), end )
  }

  const submit = fields.find( f => 'Submit' === f.component )
  const submitItem = submit ? layout.find( l => l.i === submit.id ) : undefined
  return submitItem ? submitItem.y : bottom( layout )
}

/** The step's layout with `item` inserted at `insertionY`, full rows below pushed down by its height. */
export function insertLayout ( layout: LayoutItem[], fields: FieldRef[], item: LayoutItem, afterId: string | null ): LayoutItem[] {
  const y = insertionY( layout, fields, afterId )
  return layout
    .map( l => ( l.y >= y ? { ...l, y: l.y + item.h } : l ) )
    .concat( [ { ...item, x: 0, y } ] )
}
