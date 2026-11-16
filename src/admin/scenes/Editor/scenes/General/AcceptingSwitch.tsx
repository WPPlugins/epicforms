import React, { useEffect, useState } from 'react'
// @ts-ignore: plain JS module
import { fetchAccepting, setAccepting } from '../../../../services/api'
import { toAccepting } from './accepting'

const FAILED = 'Something went wrong. Please try again.'

/* The "Accepting entries" switch: unlike the rest of the form it applies at
   once, on the live form, without saving or publishing. */
export default function AcceptingSwitch( { formId }: { formId: string } ) {
  const [ accepting, setValue ] = useState<boolean | null>( null )
  const [ busy, setBusy ] = useState( false )
  const [ error, setError ] = useState( '' )

  useEffect( () => {
    let live = true
    fetchAccepting( formId )
      .then( ( data: unknown ) => {
        if ( ! live ) return
        const next = toAccepting( data )
        if ( null === next ) setError( FAILED )
        else setValue( next )
      } )
      .catch( () => live && setError( FAILED ) )
    return () => {
      live = false
    }
  }, [ formId ] )

  function change( on: boolean ) {
    setBusy( true )
    setError( '' )
    setAccepting( formId, on )
      .then( ( data: unknown ) => {
        const next = toAccepting( data )
        if ( null === next ) throw new Error( 'Unexpected response' )
        setValue( next )
      } )
      .catch( () => setError( FAILED ) )
      .finally( () => setBusy( false ) )
  }

  return (
    <>
      <div className="general-tracking__switch">
        <label className="switch" htmlFor="availability-accepting">
          <input
            id="availability-accepting"
            type="checkbox"
            checked={ true === accepting }
            disabled={ busy || null === accepting }
            onChange={ e => change( e.target.checked ) }
          />
          <div className="slider round"/>
        </label>
        <label className="general-tracking__label" htmlFor="availability-accepting">Accepting entries</label>
      </div>
      <div className="constructor__component-description">
        Turn off to close the form right away. No need to publish.
      </div>
      { error && <span className="input-error general-tracking__error">{ error }</span> }
    </>
  )
}
