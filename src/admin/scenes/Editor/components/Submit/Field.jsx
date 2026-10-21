import React from 'react'

export default function Submit({ id, label }) {
  return (
    <>
      <input type="submit" className="btn btn__constructor btn_full-width" value={ label }/>
    </>
  )
}