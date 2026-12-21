import React from 'react'
import { Link } from 'react-router'

export interface KitAction {
  label: string
  onClick?: () => void
  to?: string
  danger?: boolean
  hidden?: boolean
  /** Plain muted text in the action's place, not a control. */
  muted?: boolean
}

/**
 * A row of actions shown as underlined words. `to` is a route link.
 *
 * @since 1.7.0
 */
export default function TextActions ( { actions }: { actions: KitAction[] } ) {
  return (
    <span className="ef-actions">
      { actions.filter( a => ! a.hidden ).map( action => {
        const className = 'ef-link' + ( action.danger ? ' ef-link--danger' : '' )

        if ( action.muted ) {
          return <span key={ action.label } className="ef-muted ef-actions__note">{ action.label }</span>
        }

        return action.to
          ? <Link key={ action.label } className={ className } to={ action.to } onClick={ action.onClick }>{ action.label }</Link>
          : <button key={ action.label } type="button" className={ className } onClick={ action.onClick }>{ action.label }</button>
      } ) }
    </span>
  )
}
