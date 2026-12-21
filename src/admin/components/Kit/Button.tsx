import React, { ButtonHTMLAttributes } from 'react'

type Props = ButtonHTMLAttributes<HTMLButtonElement> & { variant?: 'default' | 'primary' | 'danger', size?: 'sm' }

/**
 * A labelled button.
 *
 * @since 1.7.0
 */
export default function Button ( { variant = 'default', size, className, type = 'button', ...rest }: Props ) {
  const classes = [ 'ef-btn' ]

  if ( 'default' !== variant ) {
    classes.push( 'ef-btn--' + variant )
  }
  if ( size ) {
    classes.push( 'ef-btn--' + size )
  }
  if ( className ) {
    classes.push( className )
  }

  return <button type={ type } className={ classes.join( ' ' ) } { ...rest } />
}
