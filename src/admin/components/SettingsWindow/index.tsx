import React, { useEffect, useId, useRef, type KeyboardEvent } from 'react'

import usePopup from '../../hooks/Popup'
import ErrorBoundary from '../AddonSlots/ErrorBoundary'
import type { PanelPopup } from '../../contexts/Popup/types'

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'

const focusables = ( root: Element ): HTMLElement[] => Array.from( root.querySelectorAll<HTMLElement>( FOCUSABLE ) )

type FrameProps = PanelPopup & { close: () => void }

// The window an add-on opens with openPopup( { type: 'panel', … } ): a wide,
// dark dialog over the form editor. Mounted inside the editor's Redux
// <Provider>, so the add-on's Component can read and change the form.
export default function SettingsWindow(): JSX.Element | null {
  const { popup, closePopup } = usePopup()
  const open = useRef( { panel: false, closePopup } )
  open.current = { panel: 'panel' === popup.type, closePopup }

  // The popup state lives above the router: leaving the editor with the
  // window open (browser Back) mustn't bring it back over the next form.
  useEffect( () => () => { open.current.panel && open.current.closePopup() }, [] )

  return 'panel' === popup.type ? <Frame { ...( popup as PanelPopup ) } close={ closePopup } /> : null
}

function Frame( { title, subtitle, width = 'wide', Component, close }: FrameProps ) {
  const titleId = useId()
  const ref = useRef<HTMLDivElement>( null )

  // Brings focus back in, or closes on Esc, when a key is pressed with focus
  // outside the window: a deleted control or a backdrop click drops it to
  // <body>. Keys pressed inside are left to the dialog's own onKeyDown, which
  // sees a dropdown's state before React updates it.
  useEffect( () => {
    const onDocumentKeyDown = ( event: globalThis.KeyboardEvent ) => {
      const root = ref.current

      if ( ! root || root.contains( event.target as Node ) ) {
        return
      }

      if ( 'Escape' === event.key ) {
        event.preventDefault()
        close()
      } else if ( 'Tab' === event.key ) {
        const items = focusables( root )
        event.preventDefault()
        ;( event.shiftKey ? items[ items.length - 1 ] : items[ 0 ] )?.focus()
      }
    }

    document.addEventListener( 'keydown', onDocumentKeyDown )
    return () => document.removeEventListener( 'keydown', onDocumentKeyDown )
  }, [ close ] )

  useEffect( () => {
    const opener = document.activeElement as HTMLElement | null
    const body = ref.current?.querySelector( '.settings-window__body' )

    ;( ( body && focusables( body )[ 0 ] ) ?? ref.current )?.focus()

    // The opener may have been re-rendered away while the window was open.
    return () => { opener?.isConnected && opener.focus() }
  }, [] )

  const onKeyDown = ( event: KeyboardEvent<HTMLDivElement> ) => {
    const target = event.target as HTMLElement

    if ( 'Escape' === event.key ) {
      // A control with its popup open (a dropdown menu) closes that first.
      if ( 'true' !== target.getAttribute( 'aria-expanded' ) ) {
        event.preventDefault()
        close()
      }
      return
    }

    if ( 'Tab' !== event.key || event.defaultPrevented || ! ref.current ) {
      return
    }

    const items = focusables( ref.current )
    const first = items[ 0 ]
    const last = items[ items.length - 1 ]

    // Focus on the dialog itself (a click on its padding): Tab goes to the first control, Shift+Tab to the last.
    if ( ! items.includes( target ) ) {
      event.preventDefault()
      ;( event.shiftKey ? last : first )?.focus()
    } else if ( event.shiftKey && target === first ) {
      event.preventDefault()
      last.focus()
    } else if ( ! event.shiftKey && target === last ) {
      event.preventDefault()
      first.focus()
    }
  }

  return (
    // A click on the backdrop does nothing: a stray click mustn't close the window mid-edit.
    <div className="settings-window-backdrop">
      <div
        ref={ ref }
        className={ `settings-window settings-window_${ width }` }
        role="dialog"
        aria-modal="true"
        aria-labelledby={ titleId }
        tabIndex={ -1 }
        onKeyDown={ onKeyDown }
      >
        <div className="settings-window__header">
          <h2 id={ titleId } className="settings-window__title">{ title }</h2>
          { subtitle && <span className="settings-window__subtitle">{ subtitle }</span> }
          <button type="button" className="settings-window__close" aria-label="Close" onClick={ close }>×</button>
        </div>
        <div className="settings-window__body">
          <ErrorBoundary fallback={
            <div className="settings-window__footer">
              <div className="component-settings__description component-settings__description_error">This setting couldn't be shown.</div>
              <div className="settings-window__actions">
                <button type="button" className="btn__submit small-font" onClick={ close }>Close</button>
              </div>
            </div>
          }>
            <Component close={ close } />
          </ErrorBoundary>
        </div>
      </div>
    </div>
  )
}
