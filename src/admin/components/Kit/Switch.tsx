import React from 'react'

/**
 * An on/off switch with a visible label.
 *
 * @since 1.7.0
 */
export default function Switch ( { checked, onChange, label, disabled }: { checked: boolean, onChange: ( on: boolean ) => void, label: string, disabled?: boolean } ) {
  return (
    <label className="ef-switch">
      <span className="ef-switch__control">
        <input
          type="checkbox"
          role="switch"
          aria-checked={ checked }
          checked={ checked }
          disabled={ disabled }
          onChange={ e => onChange( e.target.checked ) }
        />
        <span className="ef-switch__track" aria-hidden="true" />
      </span>
      <span className="ef-switch__label">{ label }</span>
    </label>
  )
}
