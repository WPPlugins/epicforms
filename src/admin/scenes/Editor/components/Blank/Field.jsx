import React from 'react'

import transparentBackground from './bg.png'

export default function Blank({ id }) {
  return (
    <div style={{ backgroundImage: `url('${transparentBackground}')` }}/>
  )
}