import React from 'react'

/* A labelled on/off switch in a right-hand panel, in the editor's switch style. */
export default function PanelSwitch( { id, checked, onChange, children } ) {
  return (
    <div className="switch__container switch__container_panel">
      <label className="switch" htmlFor={ id }>
        <input id={ id } type="checkbox" checked={ checked } onChange={ e => onChange( e.target.checked ) }/>
        <div className="slider round"/>
      </label>
      <label className="switch__text" htmlFor={ id }>{ children }</label>
    </div>
  )
}
