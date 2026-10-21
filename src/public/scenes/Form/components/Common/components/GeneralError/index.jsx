import React from 'react'

export default function GeneralError ({ show, hint }) {
  return (
      <>
        {
            show &&
            <p className="">
              { hint }
            </p>
        }
      </>
  )
}
