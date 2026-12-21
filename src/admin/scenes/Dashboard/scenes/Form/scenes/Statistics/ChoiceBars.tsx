import React from 'react'
import { sprintf } from '@wordpress/i18n'

/**
 * One choice question's answers as labelled bars, each scaled to the most
 * picked option, with "count · percent".
 *
 * @since 1.7.0
 */
export default function ChoiceBars ( { label, options }: { label: string, options: Record<string, number> } ) {
  const entries = Object.entries( options || {} ).map( ( [ name, n ] ) => [ name, Number( n ) || 0 ] as [ string, number ] )
  const total = entries.reduce( ( acc, [ , n ] ) => acc + n, 0 )
  const most = Math.max( 0, ...entries.map( ( [ , n ] ) => n ) )

  return (
    <section className="ef-panel ef-choices">
      <h4>{ label }</h4>
      { entries.map( ( [ name, n ] ) => (
        <div key={ name } className="ef-choice">
          <span className="ef-choice__label">{ name }</span>
          <span className="ef-choice__track">
            <span className="ef-choice__fill" style={ { width: most ? `${ Math.round( ( n / most ) * 10000 ) / 100 }%` : '0%' } } />
          </span>
          <span className="ef-choice__value">{ sprintf( '%1$d · %2$d%%', n, total ? Math.round( ( n / total ) * 100 ) : 0 ) }</span>
        </div>
      ) ) }
    </section>
  )
}
