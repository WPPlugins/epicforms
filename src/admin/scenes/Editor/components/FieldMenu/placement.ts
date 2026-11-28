interface Point { x: number, y: number }
interface Size { width: number, height: number }

/* Never closer than this to a window edge */
const GAP = 8

/* One axis: open from the pointer, else back from it, else pinned to the window's gap */
function along( at: number, size: number, room: number ): number {
  if ( at + size <= room - GAP ) {
    return at
  }
  if ( at - size >= GAP ) {
    return at - size
  }
  return Math.max( GAP, Math.min( at, room - GAP - size ) )
}

/**
 * Where a right-click menu goes: at the pointer, flipped to the left of it
 * or above it when it would run off the window.
 */
export function menuPosition( pointer: Point, menu: Size, view: Size ): { left: number, top: number } {
  return {
    left: along( pointer.x, menu.width, view.width ),
    top: along( pointer.y, menu.height, view.height ),
  }
}

/**
 * The entry a key moves focus to: arrows wrap around, Home and End jump to
 * the ends. `current` is -1 while no entry has focus; null means the key
 * doesn't move focus.
 */
export function nextItem( current: number, key: string, count: number ): number | null {
  if ( count < 1 ) {
    return null
  }
  switch ( key ) {
    case 'ArrowDown':
      return current < 0 ? 0 : ( current + 1 ) % count
    case 'ArrowUp':
      return current < 0 ? count - 1 : ( current - 1 + count ) % count
    case 'Home':
      return 0
    case 'End':
      return count - 1
    default:
      return null
  }
}
