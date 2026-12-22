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

/**
 * A field box's height when nothing stretches it, in px. Some field types fill
 * their grid item (Paragraph, Blank, File upload: `height: 100%`), so their box
 * is as tall as the item; measured as it stands, each measurement would ask for
 * a row more than the item has, and the field would grow without end. The box
 * is measured at `height: auto` and put back before the browser paints.
 */
export function contentHeight( node: HTMLElement ): number {
  const height = node.style.height
  node.style.height = 'auto'
  const natural = node.getBoundingClientRect().height
  node.style.height = height
  return natural
}
