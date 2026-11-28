import { useEffect, useRef, useState, type Dispatch, type RefObject, type SetStateAction } from 'react'
import type React from 'react'

import { dropPreview, type StepMover } from '../../data/outline'

/* Pointer travel before a press becomes a drag, so a click stays a click */
const THRESHOLD = 5
/* How long a folded step must sit under the dragged field before it opens */
export const SPRING_MS = 500
/* Distance from the panel's top or bottom edge that scrolls it, and how far per frame */
const EDGE = 40
const SPEED = 8
/* The click a browser sends after a drag ends must not open the field */
const CLICK_AFTER_DRAG_MS = 300

export interface DragState {
  id: string
  /** Where the field would land: before row `index` of step `step` (index = row count: at the end). */
  line: { step: number, index: number } | null
  /** A folded step filling up, about to open. */
  spring: number | null
  /** Over another step that won't take the field. */
  refused: boolean
}

interface Options {
  form: any
  move: StepMover | null
  open: Set<number>
  setOpen: Dispatch<SetStateAction<Set<number>>>
  root: RefObject<HTMLElement | null>
  onDrop: ( next: any, id: string, to: number ) => void
}

interface Session {
  id: string
  from: number
  startX: number
  startY: number
  x: number
  y: number
  target: Element | null
  started: boolean
  /** Steps opened by holding the field over them: they fold again after the drop. */
  sprung: Set<number>
  springing: number | null
  timer: ReturnType<typeof setTimeout> | undefined
  /** The drop under the pointer, recomputed only when the spot changes. */
  spot: string | null
  preview: { form: any, index: number, to: number } | null
  scroller: HTMLElement | null
  frame: number
}

const nextFrame = ( cb: () => void ): number =>
  window.requestAnimationFrame ? window.requestAnimationFrame( cb ) : window.setTimeout( cb, 16 ) as unknown as number
const cancelFrame = ( id: number ) =>
  window.cancelAnimationFrame ? window.cancelAnimationFrame( id ) : window.clearTimeout( id )

function scrollParent ( el: HTMLElement | null ): HTMLElement | null {
  for ( let node = el?.parentElement ?? null; node; node = node.parentElement ) {
    if ( /(auto|scroll)/.test( getComputedStyle( node ).overflowY ) && node.scrollHeight > node.clientHeight ) {
      return node
    }
  }
  return null
}

const stepOf = ( form: any, id: string ): number =>
  ( form.steps ?? [] ).findIndex( ( s: any ) => s.fields.some( ( f: any ) => f.id === id ) )

/**
 * Dragging an outline row onto another step. The field lands only where the
 * drop line shows, and the line is drawn from the form the add-on's move
 * returns. A folded step opens once the field has been held over its
 * heading for SPRING_MS; letting go on a heading, or anywhere without a
 * line, moves nothing, and Escape cancels.
 */
export default function useRowDrag ( options: Options ) {
  const latest = useRef( options )
  latest.current = options

  const [ state, setState ] = useState<DragState | null>( null )
  const session = useRef<Session | null>( null )
  const clicksBlockedUntil = useRef( 0 )
  const ghost = useRef<HTMLDivElement | null>( null )

  useEffect( () => {
    const placeGhost = ( s: Session ) => {
      if ( ghost.current ) {
        ghost.current.style.left = s.x + 'px'
        ghost.current.style.top = s.y + 'px'
      }
    }

    const spring = ( s: Session, step: number | null ) => {
      if ( step === s.springing ) {
        return
      }
      clearTimeout( s.timer )
      s.springing = step
      if ( null === step ) {
        return
      }
      s.timer = setTimeout( () => {
        s.springing = null
        s.sprung.add( step )
        s.spot = null
        latest.current.setOpen( open => new Set( open ).add( step ) )
        setState( current => current && { ...current, spring: null } )
      }, SPRING_MS )
    }

    const track = ( s: Session ) => {
      const { form, move, open, root } = latest.current
      const inside = ( el: Element | null | undefined ) => Boolean( el && root.current?.contains( el ) )
      const heading = s.target?.closest?.( '[data-outline-step]' ) as HTMLElement | null
      const list = heading ? null : s.target?.closest?.( '[data-outline-list]' ) as HTMLElement | null

      let folded: number | null = null
      if ( inside( heading ) ) {
        const n = Number( heading!.dataset.outlineStep )
        folded = open.has( n ) ? null : n
      }
      spring( s, folded )

      if ( ! inside( list ) || ! move ) {
        s.spot = null
        s.preview = null
        setState( { id: s.id, line: null, spring: folded, refused: false } )
        return
      }

      const to = Number( list!.dataset.outlineList )
      const rows = [ ...list!.querySelectorAll<HTMLElement>( '[data-outline-row]' ) ]
      let at = rows.findIndex( row => {
        const box = row.getBoundingClientRect()
        return s.y < box.top + box.height / 2
      } )
      if ( -1 === at ) {
        at = rows.length
      }
      const before = rows[ at ]?.dataset.outlineRow ?? null
      const spot = `${ to }:${ before }`
      if ( spot !== s.spot ) {
        s.spot = spot
        const preview = dropPreview( form, move, s.id, to, before )
        s.preview = preview && { ...preview, to }
      }
      setState( {
        id: s.id,
        line: s.preview ? { step: to, index: s.preview.index } : null,
        spring: folded,
        refused: ! s.preview && to !== s.from,
      } )
    }

    const autoScroll = () => {
      const s = session.current
      if ( ! s?.started ) {
        return
      }
      if ( s.scroller ) {
        const box = s.scroller.getBoundingClientRect()
        const step = s.y < box.top + EDGE ? -SPEED : s.y > box.bottom - EDGE ? SPEED : 0
        const before = s.scroller.scrollTop
        s.scroller.scrollTop += step
        if ( s.scroller.scrollTop !== before ) {
          s.spot = null
          track( s )
        }
      }
      s.frame = nextFrame( autoScroll )
    }

    const end = ( drop: boolean ) => {
      const s = session.current
      session.current = null
      if ( ! s ) {
        return
      }
      clearTimeout( s.timer )
      cancelFrame( s.frame )
      if ( ! s.started ) {
        return
      }
      clicksBlockedUntil.current = Date.now() + CLICK_AFTER_DRAG_MS
      const landed = drop && s.preview ? s.preview.to : null
      if ( null !== landed ) {
        latest.current.onDrop( s.preview!.form, s.id, landed )
      }
      if ( s.sprung.size || null !== landed ) {
        latest.current.setOpen( open => {
          const next = new Set( open )
          s.sprung.forEach( n => n !== landed && next.delete( n ) )
          null !== landed && next.add( landed )
          return next
        } )
      }
      setState( null )
    }

    const onMove = ( e: MouseEvent ) => {
      const s = session.current
      if ( ! s ) {
        return
      }
      s.x = e.clientX
      s.y = e.clientY
      s.target = e.target as Element
      if ( ! s.started ) {
        if ( Math.hypot( s.x - s.startX, s.y - s.startY ) <= THRESHOLD ) {
          return
        }
        s.started = true
        s.scroller = scrollParent( latest.current.root.current )
        s.frame = nextFrame( autoScroll )
      }
      e.preventDefault()
      placeGhost( s )
      track( s )
    }

    const onUp = ( e: MouseEvent ) => {
      const s = session.current
      if ( s?.started ) {
        s.x = e.clientX
        s.y = e.clientY
        s.target = e.target as Element
        track( s )
      }
      end( true )
    }

    const onCancel = () => end( false )

    /* Capture phase on the window: the editor's own Escape (deselect) never sees it */
    const onKey = ( e: KeyboardEvent ) => {
      if ( 'Escape' === e.key && session.current?.started ) {
        e.preventDefault()
        e.stopPropagation()
        end( false )
      }
    }

    window.addEventListener( 'pointermove', onMove )
    window.addEventListener( 'pointerup', onUp )
    window.addEventListener( 'pointercancel', onCancel )
    window.addEventListener( 'keydown', onKey, true )
    return () => {
      window.removeEventListener( 'pointermove', onMove )
      window.removeEventListener( 'pointerup', onUp )
      window.removeEventListener( 'pointercancel', onCancel )
      window.removeEventListener( 'keydown', onKey, true )
      const s = session.current
      if ( s ) {
        clearTimeout( s.timer )
        cancelFrame( s.frame )
        session.current = null
      }
    }
  }, [] )

  /** Starts watching a press on a row; it becomes a drag once the pointer travels. */
  const onPointerDown = ( id: string ) => ( e: React.PointerEvent | React.MouseEvent ) => {
    const { move, form } = latest.current
    if ( ! move || 0 !== e.button ) {
      return
    }
    session.current = {
      id, from: stepOf( form, id ),
      startX: e.clientX, startY: e.clientY, x: e.clientX, y: e.clientY, target: null,
      started: false, sprung: new Set(), springing: null, timer: undefined,
      spot: null, preview: null, scroller: null, frame: 0,
    }
  }

  /** False for the click that ends a drag. */
  const clickAllowed = () => Date.now() >= clicksBlockedUntil.current

  return { drag: state, ghost, onPointerDown, clickAllowed }
}
