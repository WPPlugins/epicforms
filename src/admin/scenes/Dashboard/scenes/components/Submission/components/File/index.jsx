import React from 'react'

/* Submissions-list cell for a File field: the file names. */
export default function File ({ id, field }) {
  const names = Array.isArray( field?.value )
    ? field.value.map( v => ( v && 'string' === typeof v.name ? v.name : '' ) ).filter( Boolean ).join( ', ' )
    : ''

  return <span key={ `field${ id }` }>{ names || '__' }</span>
}
