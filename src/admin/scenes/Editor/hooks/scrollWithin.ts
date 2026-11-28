/**
 * Scrolls the editor's middle column (`.slide-part`) so `el` shows, without
 * scrolling anything around it: scrollIntoView would also move the admin page
 * and push the editor's top bar out of view.
 */
export function scrollWithin ( el: Element | null, block: 'start' | 'nearest' = 'nearest', behavior: ScrollBehavior = 'auto' ): void {
  const column = el?.closest( '.slide-part' ) as HTMLElement | null
  if ( ! el || ! column ) {
    return
  }
  const box = column.getBoundingClientRect()
  const rect = el.getBoundingClientRect()
  const margin = 24
  let delta = 0
  if ( 'start' === block ) {
    delta = rect.top - box.top - margin
  } else if ( rect.top < box.top ) {
    delta = rect.top - box.top - margin
  } else if ( rect.bottom > box.bottom ) {
    delta = Math.min( rect.bottom - box.bottom + margin, rect.top - box.top - margin )
  }
  if ( 0 !== delta ) {
    column.scrollBy( { top: delta, behavior } )
  }
}
