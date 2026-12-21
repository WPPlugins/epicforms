import React from 'react'

/**
 * A small count bubble. Nothing at 0.
 *
 * @since 1.7.0
 */
export default function Count ( { value, tone = 'grey' }: { value: number, tone?: 'red' | 'grey' } ) {
  if ( ! value ) {
    return null
  }

  return <span className={ 'ef-count' + ( 'red' === tone ? ' ef-count--red' : '' ) }>{ value }</span>
}
