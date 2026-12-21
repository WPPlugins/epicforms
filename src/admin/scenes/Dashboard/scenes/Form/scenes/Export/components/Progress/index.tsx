import React from 'react'
import { __ } from '@wordpress/i18n'

import { realtimeExportSubmissions } from '../../../../../../../../services/api'
import usePopup from '@epicformbuilder/admin/hooks/Popup'
import { Button } from '../../../../../../../../components/Kit'

type ProgressProps = {
  uid: string,
  type: 'csv',
  /** Y-m-d, the first day exported. */
  from: string,
  /** Y-m-d, the last day exported. */
  to: string,
  disabled?: boolean,
  className?: string,
  children: React.ReactNode,
  addExportedToList: ( start: number, limit: number ) => Promise<void>,
}

/* Starts an export and follows its NDJSON progress in a popup. */
export default function Progress ( { uid, type, from, to, disabled, className, addExportedToList, children }: ProgressProps ) {

  const { openPopup, closePopup } = usePopup<'export-progress'>()

  const handleClick = async () => {
    let response: Response

    try {
      response = await realtimeExportSubmissions( uid, type, from, to )
    } catch {
      openPopup( { type: 'export-progress', status: 'failed', progress: 0 } as any )
      return
    }

    const reader = response.body?.getReader()
    const decoder = new TextDecoder( 'utf-8' )

    while ( reader ) {
      const { done, value } = await reader.read()
      if ( done ) {
        addExportedToList( 0, 1 )
        setTimeout( closePopup, 1000 )
        break
      }

      const lines = decoder.decode( value, { stream: true } ).split( '\n' )
      const line = lines[ lines.length - 2 ]?.trim() || ''

      if ( ! line ) {
        continue
      }

      try {
        const { status, progress } = JSON.parse( line )
        openPopup( { type: 'export-progress', status, progress } )

        // For better UX, pause when the popup shows a new stage.
        if ( 'exporting' !== status ) {
          await new Promise( resolve => setTimeout( resolve, 500 ) )
        }
      } catch ( e ) {
        console.error( __( 'Invalid JSON:', 'epicforms' ), line )
      }
    }
  }

  return (
    <Button variant="primary" className={ className } disabled={ disabled } onClick={ handleClick }>
      { children }
    </Button>
  )
}
