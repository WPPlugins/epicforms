import React, { useRef, useState } from 'react'

import './index.css'

import MoreSVG from '@epicformbuilder/admin/images/more.svg?react'
import Menu from '../FieldMenu/Menu'
import { DuplicateSVG, Grip, TrashSVG } from './icons'

const stop = handler => e => {
  e.preventDefault()
  e.stopPropagation()
  handler()
}

/**
 * The toolbar on the selected field or action: a drag cue, Duplicate,
 * Delete, and a More menu for add-on entries (`more`), opened by a click.
 * More hides itself while its menu renders nothing.
 */
export default function Toolbar( { onDuplicate, onDelete, more = null, draggable = false, canDuplicate = true } ) {
  const [ open, setOpen ] = useState( false )
  const moreButton = useRef( null )

  return (
    <div className="toolbar">
      { draggable && <span className="toolbar__grip" title="Drag to move"><Grip/></span> }
      { onDuplicate && (
        <button type="button" className="toolbar__button" aria-label="Duplicate" title={ canDuplicate ? 'Duplicate' : 'This form can’t have another one' } disabled={ ! canDuplicate } onClick={ stop( () => canDuplicate && onDuplicate() ) }>
          <DuplicateSVG/>
        </button>
      ) }
      <button type="button" className="toolbar__button" aria-label="Delete" title="Delete" onClick={ stop( onDelete ) }>
        <TrashSVG/>
      </button>
      { more && (
        <div className="toolbar__more">
          <button
            ref={ moreButton }
            type="button"
            className="toolbar__more-button"
            aria-label="More"
            title="More"
            aria-haspopup="menu"
            aria-expanded={ open }
            onClick={ stop( () => setOpen( was => ! was ) ) }
          >
            <MoreSVG/>
          </button>
          <Menu
            className="toolbar__more-menu field-menu_toolbar"
            open={ open }
            onClose={ () => setOpen( false ) }
            ignore={ moreButton }
          >
            { more }
          </Menu>
        </div>
      ) }
    </div>
  )
}
