/** The canvas grid's row height (GridLayout's rowHeight), in px. */
export const ROW_HEIGHT = 5

/** A canvas item's bottom margin (.constructor__component), in px. */
const ITEM_MARGIN = 5

/**
 * The grid rows a field needs to show all of its content: its measured box
 * (padding included) plus its bottom margin, rounded up to whole rows. Null
 * before the field has been measured.
 */
export function rowsFor( height: number | null | undefined ): number | null {
  return 'number' === typeof height && 0 < height ? Math.ceil( ( height + ITEM_MARGIN ) / ROW_HEIGHT ) : null
}
